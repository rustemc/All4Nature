<?php
// Kişisel veri saklama ve periyodik silme (KVKK / GDPR, Aşama 5b).
// Etkinlik / ziyaret tarihi geçmiş ve bekleme süresi dolmuş başvuruları siler; silmeden önce
// anonim sayılarını (booking_stats) saklar ve kişisel veri içermeyen bir silme kaydı (purge_log) yazar.
// Hem komut satırı betiği (app/tools/purge.php, cron) hem panel sayfası (/admin/data-retention) bunu kullanır.

// Tarih geçtikten sonra başvuru kaç gün daha tutulur (personelin son işleri için: iptal,
// teşekkür, rapor). config.php'de 'purge_keep_days' ile değiştirilebilir.
const PURGE_KEEP_DAYS_DEFAULT = 30;
// KVKK kararı (Rüstem, 2026-11-28): veri tarih geçtikten sonra en geç 6 ay içinde silinir.
// Ayar ne yazılırsa yazılsın bekleme süresi 150 günü geçemez: ayda bir çalışan cron ile
// en kötü durumda 150 + 30 = 180 gün (6 ay). Yanlış ayarla verinin yıllarca kalmasını önler.
const PURGE_KEEP_DAYS_MAX = 150;
// Silme kayıtları (purge_log) en az 3 yıl tutulur; daha eskileri temizlenir.
const PURGE_LOG_KEEP_YEARS = 3;
// Otomatik silme en fazla bu kadar gün çalışmazsa panelde uyarı çıkar (6 ay kuralı).
const PURGE_WARN_AFTER_DAYS = 180;
// Bir seferde silinen kimlik sayısı (çok uzun SQL olmasın diye parça parça)
const PURGE_CHUNK = 500;

// Geçerli bekleme süresi (gün): 0 ile PURGE_KEEP_DAYS_MAX arasına sıkıştırılır
function purge_keep_days(): int
{
    $days = (int) config('purge_keep_days', PURGE_KEEP_DAYS_DEFAULT);
    return max(0, min(PURGE_KEEP_DAYS_MAX, $days));
}

// Bu tarihten ÖNCEKİ (etkinlik/ziyaret tarihi) başvurular silinir: bugün - bekleme süresi
function purge_cutoff_date(): string
{
    return date('Y-m-d', strtotime('-' . purge_keep_days() . ' days'));
}

// Başvurunun "tarihi": ziyarette ziyaret günü, etkinlikte etkinliğin BİTİŞ günü (çok günlü
// etkinlik bitmeden silinmesin). Etkinlik panelden silinmişse (event_id boş) başvuru günü.
// Sabit SQL parçası; içine dışarıdan değer girmez.
const PURGE_DATE_SQL = 'COALESCE(b.visit_date, ev.end_date, ev.start_date, DATE(b.created_at))';

// Silinecek başvurular (yalnızca istatistik için gereken, kişisel olmayan sütunlar).
// Ad, telefon, e-posta, şehir, not burada okunmaz bile.
function purge_candidates(string $cutoff): array
{
    $stmt = db()->prepare(
        'SELECT b.id, b.center_id, b.booking_type, b.country, b.participants, b.status,
                ' . PURGE_DATE_SQL . ' AS booking_date
           FROM bookings b
      LEFT JOIN events ev ON ev.id = b.event_id
          WHERE ' . PURGE_DATE_SQL . ' < ?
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

// Silmeyi çalıştırır.
//  $dry_run = true: hiçbir şey silinmez/yazılmaz, yalnızca ne olacağı hesaplanır (deneme).
//  $run_by : kaydı kimin başlattığı ('cron' veya panel kullanıcı adı) — kişisel veri değil, personel hesabı.
// Dönen: ['dry_run', 'cutoff', 'keep_days', 'bookings', 'by_center' => [center_id => sayı],
//          'logs_removed', 'resets_removed']
function purge_run(bool $dry_run, string $run_by): array
{
    $cutoff = purge_cutoff_date();
    $rows   = purge_candidates($cutoff);
    $by_center = [];
    foreach ($rows as $r) {
        $by_center[(int) $r['center_id']] = ($by_center[(int) $r['center_id']] ?? 0) + 1;
    }
    $log_cutoff = date('Y-m-d H:i:s', strtotime('-' . PURGE_LOG_KEEP_YEARS . ' years'));
    $result = [
        'dry_run' => $dry_run, 'cutoff' => $cutoff, 'keep_days' => purge_keep_days(),
        'bookings' => count($rows), 'by_center' => $by_center,
        'logs_removed' => 0, 'resets_removed' => 0,
    ];

    if ($dry_run) {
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
        // Tek işlem (transaction): sayılar kaydedilip başvurular silinir; arada hata olursa
        // HİÇBİRİ yapılmaz. Böylece istatistik ile silinen kayıt sayısı hep tutarlı kalır.
        $pdo->beginTransaction();

        // 1) Anonim sayılar: aynı grup daha önce varsa üstüne eklenir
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

        // 2) Başvuruları sil. "?, ?, ?" listesi yalnızca sayıya göre üretilir; değerler "?" ile gider.
        // Tarih koşulu DELETE'te tekrar edilir: okuma ile silme arasında tarihi değişen
        // (ör. ziyaret günü ileri alınan) bir başvuru yanlışlıkla silinmesin.
        $deleted = 0;
        foreach (array_chunk(array_column($rows, 'id'), PURGE_CHUNK) as $chunk) {
            $marks = implode(', ', array_fill(0, count($chunk), '?'));
            $del = $pdo->prepare(
                'DELETE b FROM bookings b LEFT JOIN events ev ON ev.id = b.event_id
                  WHERE b.id IN (' . $marks . ') AND ' . PURGE_DATE_SQL . ' < ?'
            );
            $del->execute(array_merge(array_map('intval', $chunk), [$cutoff]));
            $deleted += $del->rowCount();
        }
        $result['bookings'] = $deleted;

        // 3) Silme kaydı: her otomatik çalışma kaydedilir (0 silinse bile; periyodik silmenin
        //    yapıldığının kanıtı). İçinde kişisel veri yok: yalnızca sayı, kural ve kim çalıştırdı.
        $pdo->prepare('INSERT INTO purge_log (run_by, deleted_count, rule) VALUES (?, ?, ?)')
            ->execute([mb_substr($run_by, 0, 60), $deleted,
                'Automatic purge: event/visit date before ' . $cutoff . ' (kept ' . $result['keep_days'] . ' days after the date)']);

        // 4) 3 yıldan eski silme kayıtları ve süresi dolmuş şifre sıfırlama kodları
        $stmt = $pdo->prepare('DELETE FROM purge_log WHERE run_at < ?');
        $stmt->execute([$log_cutoff]);
        $result['logs_removed'] = $stmt->rowCount();
        $result['resets_removed'] = $pdo->exec('DELETE FROM password_resets WHERE expires_at < NOW()');

        // 5) Son çalışma zamanı (panelde "6 aydır silme yapılmadı" uyarısı için)
        $pdo->prepare('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = ?')
            ->execute(['last_purge_at', date('Y-m-d H:i:s'), date('Y-m-d H:i:s')]);

        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    } finally {
        db()->query("SELECT RELEASE_LOCK('a4n_purge')");
    }

    // Teknik log: yalnızca sayı (kişisel veri yok)
    app_log('INFO', 'Purge by ' . $run_by . ': ' . $result['bookings'] . ' applications deleted (cutoff ' . $cutoff . ')');
    return $result;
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
