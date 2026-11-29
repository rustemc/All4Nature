<?php
// Kişisel veri saklama ve periyodik silme (KVKK / GDPR, Aşama 5b).
// Etkinlik / ziyaret tarihi geçmiş ve bekleme süresi dolmuş başvurular için:
//  - "Confirmed" (processed) olanlar ARŞİVLENİR: ad/kurum, merkez, tarih, kişi sayısı, ülke kalır
//    (proje denetimi için kanıt); telefon, e-posta, şehir ve notlar silinir.
//  - Diğerleri (new, read, cancelled) tamamen SİLİNİR.
//  - Arşiv tarihi (archive_until) geçince arşivdeki kayıtlar da silinir.
// Her işlemde önce anonim sayılar (booking_stats) saklanır, sonra kişisel veri içermeyen bir silme
// kaydı (purge_log) yazılır. Komut satırı betiği (app/tools/purge.php, cron) ve panel sayfası
// (/admin/data-retention) bunu kullanır.

// Tarih geçtikten sonra iletişim bilgileri kaç gün daha tutulur (personelin son işleri için:
// teşekkür, geri bildirim, rapor). config.php'de 'purge_keep_days' ile değiştirilebilir.
const PURGE_KEEP_DAYS_DEFAULT = 150;
// KVKK kararı (Rüstem, 2026-11-28): iletişim bilgisi tarih geçtikten sonra en geç 6 ay içinde silinir.
// Ayar ne yazılırsa yazılsın bekleme süresi 150 günü geçemez: ayda bir çalışan cron ile
// en kötü durumda 150 + 30 = 180 gün (6 ay). Yanlış ayarla verinin yıllarca kalmasını önler.
const PURGE_KEEP_DAYS_MAX = 150;
// Arşiv (onaylı başvuruların ad + tarih kaydı) bu tarihe kadar tutulur (Rüstem, 2026-11-29:
// Interreg denetimi için). Proje Nisan 2028'de biter; belgeler bitişten sonra yıllarca saklanır.
// Kesin süre JTS'ye sorulmalı; config.php'de 'archive_until' ile değiştirilebilir.
const PURGE_ARCHIVE_UNTIL_DEFAULT = '2033-12-31';
// Silme kayıtları (purge_log) en az 3 yıl tutulur; daha eskileri temizlenir.
const PURGE_LOG_KEEP_YEARS = 3;
// Otomatik silme en fazla bu kadar gün çalışmazsa panelde uyarı çıkar (6 ay kuralı).
const PURGE_WARN_AFTER_DAYS = 180;
// Bir seferde işlenen kimlik sayısı (çok uzun SQL olmasın diye parça parça)
const PURGE_CHUNK = 500;

// Geçerli bekleme süresi (gün): 0 ile PURGE_KEEP_DAYS_MAX arasına sıkıştırılır
function purge_keep_days(): int
{
    $days = (int) config('purge_keep_days', PURGE_KEEP_DAYS_DEFAULT);
    return max(0, min(PURGE_KEEP_DAYS_MAX, $days));
}

// Bu tarihten ÖNCEKİ (etkinlik/ziyaret tarihi) başvurular işlenir: bugün - bekleme süresi
function purge_cutoff_date(): string
{
    return date('Y-m-d', strtotime('-' . purge_keep_days() . ' days'));
}

// Arşivin son günü (YYYY-MM-DD). Ayar geçersizse varsayılan kullanılır.
function purge_archive_until(): string
{
    $value = (string) config('archive_until', PURGE_ARCHIVE_UNTIL_DEFAULT);
    return valid_date($value) ? $value : PURGE_ARCHIVE_UNTIL_DEFAULT;
}

// Başvurunun "tarihi": ziyarette ziyaret günü, etkinlikte etkinliğin BİTİŞ günü (çok günlü
// etkinlik bitmeden işlenmesin). Etkinlik panelden silinmişse (event_id boş) başvuru günü.
// Sabit SQL parçası; içine dışarıdan değer girmez.
const PURGE_DATE_SQL = 'COALESCE(b.visit_date, ev.end_date, ev.start_date, DATE(b.created_at))';

// İşlenecek (henüz arşivlenmemiş) başvurular. Yalnızca istatistik ve karar için gereken,
// kişisel olmayan sütunlar okunur; ad, telefon, e-posta, not burada okunmaz bile.
function purge_candidates(string $cutoff): array
{
    $stmt = db()->prepare(
        'SELECT b.id, b.center_id, b.booking_type, b.country, b.participants, b.status,
                ' . PURGE_DATE_SQL . ' AS booking_date
           FROM bookings b
      LEFT JOIN events ev ON ev.id = b.event_id
          WHERE b.archived_at IS NULL AND ' . PURGE_DATE_SQL . ' < ?
       ORDER BY b.id'
    );
    $stmt->execute([$cutoff]);
    return $stmt->fetchAll();
}

// Adayları merkez + ay + tür + ülke gruplarına toplar (anonim sayılar)
function purge_group_stats(array $rows): array
{
    $groups = [];
    foreach ($rows as $r) {
        // Ülke serbest metin: boşluklar ve büyük/küçük harf farkı aynı gruba düşsün
        $country = mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $r['country'])), 0, 80);
        $country = $country === '' ? '-' : mb_convert_case($country, MB_CASE_TITLE, 'UTF-8');
        $month   = substr((string) $r['booking_date'], 0, 7);
        $key     = $r['center_id'] . '|' . $month . '|' . $r['booking_type'] . '|' . $country;
        if (!isset($groups[$key])) {
            $groups[$key] = [
                'center_id' => (int) $r['center_id'], 'month' => $month,
                'booking_type' => $r['booking_type'], 'country' => $country,
                'bookings' => 0, 'participants' => 0, 'confirmed' => 0, 'cancelled' => 0,
            ];
        }
        $g = &$groups[$key];
        $g['bookings']++;
        if ($r['status'] !== 'cancelled') {
            $g['participants'] += (int) $r['participants'];
        }
        if ($r['status'] === 'processed') {
            $g['confirmed']++;
        }
        if ($r['status'] === 'cancelled') {
            $g['cancelled']++;
        }
        unset($g);
    }
    return array_values($groups);
}

// Kimlik listesi için "?, ?, ?" metni (yalnızca sayıya göre üretilir; değerler yine "?" ile gider)
function purge_marks(array $ids): string
{
    return implode(', ', array_fill(0, count($ids), '?'));
}

// Silmeyi / arşivlemeyi çalıştırır.
//  $dry_run = true: hiçbir şey değişmez, yalnızca ne olacağı hesaplanır (deneme).
//  $run_by : kaydı kimin başlattığı ('cron' veya panel kullanıcı adı) — personel hesabı, kişisel veri değil.
// Dönen: ['dry_run', 'cutoff', 'keep_days', 'archive_until',
//         'deleted'  => tamamen silinen (onaysız/iptal) başvuru,
//         'archived' => iletişim bilgisi silinip arşive alınan onaylı başvuru,
//         'total'    => deleted + archived, 'by_center' => [center_id => total],
//         'archive_deleted' => arşiv tarihi geçtiği için arşivden silinen,
//         'logs_removed', 'resets_removed']
function purge_run(bool $dry_run, string $run_by): array
{
    $cutoff  = purge_cutoff_date();
    $until   = purge_archive_until();
    $rows    = purge_candidates($cutoff);
    // Arşiv süresi dolduysa onaylılar da artık arşivlenmez, doğrudan silinir
    $archive_expired = date('Y-m-d') > $until;
    $archive_ids = [];
    $delete_ids  = [];
    $by_center   = [];
    foreach ($rows as $r) {
        if ($r['status'] === 'processed' && !$archive_expired) {
            $archive_ids[] = (int) $r['id'];
        } else {
            $delete_ids[] = (int) $r['id'];
        }
        $by_center[(int) $r['center_id']] = ($by_center[(int) $r['center_id']] ?? 0) + 1;
    }
    $log_cutoff = date('Y-m-d H:i:s', strtotime('-' . PURGE_LOG_KEEP_YEARS . ' years'));
    $result = [
        'dry_run' => $dry_run, 'cutoff' => $cutoff, 'keep_days' => purge_keep_days(), 'archive_until' => $until,
        'deleted' => count($delete_ids), 'archived' => count($archive_ids), 'total' => count($rows),
        'by_center' => $by_center, 'archive_deleted' => 0, 'logs_removed' => 0, 'resets_removed' => 0,
    ];

    if ($dry_run) {
        if ($archive_expired) {
            $result['archive_deleted'] = (int) db()->query('SELECT COUNT(*) FROM bookings WHERE archived_at IS NOT NULL')->fetchColumn();
        }
        $stmt = db()->prepare('SELECT COUNT(*) FROM purge_log WHERE run_at < ?');
        $stmt->execute([$log_cutoff]);
        $result['logs_removed'] = (int) $stmt->fetchColumn();
        $result['resets_removed'] = (int) db()->query('SELECT COUNT(*) FROM password_resets WHERE expires_at < NOW()')->fetchColumn();
        return $result;
    }

    // Aynı anda iki silme çalışmasın (ör. cron ile panel düğmesi aynı anda): MySQL kilidi
    if ((int) db()->query("SELECT GET_LOCK('a4n_purge', 10)")->fetchColumn() !== 1) {
        throw new RuntimeException('Another purge is already running.');
    }
    $pdo = db();
    try {
        // Tek işlem (transaction): sayılar, arşivleme ve silme birlikte yapılır; arada hata olursa
        // HİÇBİRİ yapılmaz. Böylece istatistik ile işlenen kayıt sayısı hep tutarlı kalır.
        $pdo->beginTransaction();

        // 1) Anonim sayılar (arşivlenenler de dahil; her başvuru yalnızca bir kez sayılır,
        //    çünkü arşivlenen başvuru bir daha aday olmaz). Aynı grup varsa üstüne eklenir.
        $stat = $pdo->prepare(
            'INSERT INTO booking_stats (center_id, month, booking_type, country, bookings, participants, confirmed, cancelled)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE bookings = bookings + ?, participants = participants + ?,
                                     confirmed = confirmed + ?, cancelled = cancelled + ?'
        );
        foreach (purge_group_stats($rows) as $g) {
            $stat->execute([
                $g['center_id'], $g['month'], $g['booking_type'], $g['country'],
                $g['bookings'], $g['participants'], $g['confirmed'], $g['cancelled'],
                $g['bookings'], $g['participants'], $g['confirmed'], $g['cancelled'],
            ]);
        }

        // 2) Onaylı başvurular: iletişim bilgileri silinir, kayıt arşive alınır.
        // Durum ve tarih koşulu tekrar edilir: okuma ile yazma arasında durumu/tarihi değişen
        // bir başvuru yanlış işlenmesin.
        $archived = 0;
        foreach (array_chunk($archive_ids, PURGE_CHUNK) as $chunk) {
            $upd = $pdo->prepare(
                "UPDATE bookings b LEFT JOIN events ev ON ev.id = b.event_id
                    SET b.phone = '', b.email = NULL, b.city = '', b.notes = NULL, b.admin_note = NULL,
                        b.archived_at = NOW()
                  WHERE b.id IN (" . purge_marks($chunk) . ") AND b.status = 'processed'
                    AND b.archived_at IS NULL AND " . PURGE_DATE_SQL . ' < ?'
            );
            $upd->execute(array_merge($chunk, [$cutoff]));
            $archived += $upd->rowCount();
        }

        // 3) Diğerleri tamamen silinir
        $deleted = 0;
        foreach (array_chunk($delete_ids, PURGE_CHUNK) as $chunk) {
            $del = $pdo->prepare(
                "DELETE b FROM bookings b LEFT JOIN events ev ON ev.id = b.event_id
                  WHERE b.id IN (" . purge_marks($chunk) . ") AND (b.status <> 'processed' OR ?)
                    AND b.archived_at IS NULL AND " . PURGE_DATE_SQL . ' < ?'
            );
            $del->execute(array_merge($chunk, [$archive_expired ? 1 : 0, $cutoff]));
            $deleted += $del->rowCount();
        }

        // 4) Arşiv süresi dolduysa arşiv de silinir (sayıları 1. adımda zaten alınmıştı)
        $archive_deleted = 0;
        if ($archive_expired) {
            $archive_deleted = $pdo->exec('DELETE FROM bookings WHERE archived_at IS NOT NULL');
        }
        $result['archived'] = $archived;
        $result['deleted']  = $deleted;
        $result['total']    = $archived + $deleted;
        $result['archive_deleted'] = $archive_deleted;

        // 5) Silme kaydı: her otomatik çalışma kaydedilir (0 olsa bile; periyodik silmenin
        //    yapıldığının kanıtı). Kişisel veri yok: yalnızca sayı, kural ve kim çalıştırdı.
        $rule = 'Automatic purge: date before ' . $cutoff . ' (kept ' . $result['keep_days'] . ' days). '
            . $deleted . ' deleted, ' . $archived . ' confirmed archived without contact details'
            . ($archive_deleted > 0 ? ', ' . $archive_deleted . ' deleted from archive (archive ended ' . $until . ')' : '');
        $pdo->prepare('INSERT INTO purge_log (run_by, deleted_count, rule) VALUES (?, ?, ?)')
            ->execute([mb_substr($run_by, 0, 60), $deleted + $archived + $archive_deleted, mb_substr($rule, 0, 255)]);

        // 6) 3 yıldan eski silme kayıtları ve süresi dolmuş şifre sıfırlama kodları
        $stmt = $pdo->prepare('DELETE FROM purge_log WHERE run_at < ?');
        $stmt->execute([$log_cutoff]);
        $result['logs_removed'] = $stmt->rowCount();
        $result['resets_removed'] = $pdo->exec('DELETE FROM password_resets WHERE expires_at < NOW()');

        // 7) Son çalışma zamanı (panelde "6 aydır silme yapılmadı" uyarısı için)
        $now = date('Y-m-d H:i:s');
        $pdo->prepare('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = ?')
            ->execute(['last_purge_at', $now, $now]);

        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    } finally {
        db()->query("SELECT RELEASE_LOCK('a4n_purge')");
    }

    // Teknik log: yalnızca sayılar (kişisel veri yok)
    app_log('INFO', 'Purge by ' . $run_by . ': ' . $result['deleted'] . ' deleted, ' . $result['archived']
        . ' archived, ' . $result['archive_deleted'] . ' deleted from archive (cutoff ' . $cutoff . ')');
    return $result;
}

// Arşivdeki (iletişim bilgisi silinmiş, onaylı) başvuru sayısı
function purge_archive_count(): int
{
    return (int) db()->query('SELECT COUNT(*) FROM bookings WHERE archived_at IS NOT NULL')->fetchColumn();
}

// Son otomatik silmenin zamanı ('Y-m-d H:i:s') veya hiç çalışmadıysa null
function purge_last_run(): ?string
{
    try {
        $stmt = db()->prepare('SELECT value FROM settings WHERE name = ?');
        $stmt->execute(['last_purge_at']);
        $value = $stmt->fetchColumn();
        return $value === false || $value === null ? null : (string) $value;
    } catch (PDOException $ex) {
        return null;
    }
}

// Otomatik silme çok uzun süredir (ya da hiç) çalışmadı mı? (panel uyarısı)
function purge_overdue(): bool
{
    $last = purge_last_run();
    return $last === null || strtotime($last) < strtotime('-' . PURGE_WARN_AFTER_DAYS . ' days');
}
