<?php
// Footer'daki "Total visitors" sayacı. Çerez kullanmaz, IP adresi saklamaz.
// Her ziyaretçi günde bir kez sayılır; veritabanında yalnızca günlük toplamlar kalır.
// footer.php her ziyaretçi sayfasında visitor_track() ve visitor_total() çağırır.
//
// Nasıl çalışır (kişisel veri olmadan):
//  - IP adresi + tarayıcı türü, o güne ait RASTGELE bir anahtarla tek yönlü özetlenir
//    (hash = geri çevrilemeyen parmak izi). Aynı kişi aynı gün tekrar gelirse aynı özet
//    çıkar ve ikinci kez sayılmaz.
//  - Anahtar her gün yenisiyle değiştirilir, eskisi silinir. Önceki günlerin özetleri de
//    silinir. Böylece bir ziyaretçi günler arasında takip edilemez.
//  - Kalıcı tabloda (visitor_stats) yalnızca "gün, ziyaretçi sayısı, sayfa görüntüleme" var.

// Arama motoru botları ve otomatik araçlar sayılmaz (tarayıcı adında bu kelimeler geçerse)
const VISITOR_BOT_PATTERN = '/bot|crawl|spider|slurp|archiver|fetch|scan|monitor|preview|headless|lighthouse|pingdom|uptime|curl|wget|python|java\/|php\/|go-http|okhttp|axios|node|httpclient|libwww|facebookexternalhit|embedly|whatsapp|telegram/i';

// Bu istek sayılmalı mı? Yalnızca gerçek bir tarayıcının başarılı GET sayfa açılışı.
function visitor_should_count(): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
        return false;                         // form gönderimi (POST) sayfa ziyareti değil
    }
    if (http_response_code() !== 200) {
        return false;                         // 404 vb. sayfalar sayılmaz
    }
    $agent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($agent === '' || preg_match(VISITOR_BOT_PATTERN, $agent)) {
        return false;
    }
    // Tarayıcının "belki tıklanır" diye önceden yüklediği sayfalar (prefetch) sayılmaz
    $purpose = strtolower((string) ($_SERVER['HTTP_SEC_PURPOSE'] ?? $_SERVER['HTTP_PURPOSE'] ?? ''));
    if (strpos($purpose, 'prefetch') !== false || strpos($purpose, 'prerender') !== false) {
        return false;
    }
    return true;
}

// Bugünün rastgele anahtarını verir; gün değiştiyse yenisini üretir ve dünkü özetleri siler.
function visitor_daily_salt(string $today): string
{
    $stmt = db()->prepare('SELECT value FROM settings WHERE name = ?');
    $stmt->execute(['visitor_salt']);
    $stored = $stmt->fetchColumn();
    // Kayıt biçimi: "2026-11-29:64-karakterlik-rastgele-anahtar"
    if (is_string($stored) && strpos($stored, $today . ':') === 0) {
        return substr($stored, 11);
    }

    // Yeni gün: yeni rastgele anahtar. Eski anahtar üzerine yazılarak yok edilir.
    $salt = bin2hex(random_bytes(32));
    if ($stored === false) {
        db()->prepare('INSERT IGNORE INTO settings (name, value) VALUES (?, ?)')
            ->execute(['visitor_salt', $today . ':' . $salt]);
    } else {
        // Aynı anda iki istek gelirse yalnızca biri yazabilsin (WHERE eski değer)
        db()->prepare('UPDATE settings SET value = ? WHERE name = ? AND value = ?')
            ->execute([$today . ':' . $salt, 'visitor_salt', $stored]);
    }
    visitor_cleanup($today);

    // Yarışı kaybeden istek de kazananın anahtarını kullansın
    $stmt->execute(['visitor_salt']);
    return substr((string) $stmt->fetchColumn(), 11);
}

// Önceki günlerin özetlerini siler (komut satırındaki purge.php de çağırır)
function visitor_cleanup(string $today): int
{
    $stmt = db()->prepare('DELETE FROM visitor_hashes WHERE day < ?');
    $stmt->execute([$today]);
    return $stmt->rowCount();
}

// Bu sayfa açılışını sayar. Hata olursa site çalışmaya devam eder (sayaç önemsiz).
function visitor_track(): void
{
    if (!visitor_should_count()) {
        return;
    }
    try {
        $today = date('Y-m-d');
        $salt  = visitor_daily_salt($today);
        // Gizlilik: yalnızca REMOTE_ADDR (X-Forwarded-For'a güvenilmez, sahte olabilir).
        // Özet geri çevrilemez; anahtar ertesi gün silindiği için sonradan da çözülemez.
        $hash = hash_hmac('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? ''), $salt, true);

        // INSERT IGNORE: aynı özet bugün zaten varsa eklenmez -> rowCount 0 = tekrar gelen ziyaretçi
        $ins = db()->prepare('INSERT IGNORE INTO visitor_hashes (day, hash) VALUES (?, ?)');
        $ins->execute([$today, $hash]);
        $new_visitor = $ins->rowCount() === 1 ? 1 : 0;

        db()->prepare(
            'INSERT INTO visitor_stats (day, visitors, page_views) VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE visitors = visitors + ?, page_views = page_views + 1'
        )->execute([$today, $new_visitor, $new_visitor]);
    } catch (Throwable $ex) {
        // Tablo/sütun yoksa (veritabanı güncellemesi çalıştırılmamış) sessiz geç: panel zaten
        // sarı kutuyla uyarır; her sayfa açılışında log dosyası şişmesin. Diğer hatalar log'a.
        $missing = $ex instanceof PDOException && in_array((string) $ex->getCode(), ['42S02', '42S22'], true);
        if (!$missing) {
            app_log('WARNING', 'Visitor counter: ' . $ex->getMessage());
        }
    }
}

// Sitenin açıldığı günden bu yana toplam ziyaretçi (her kişi günde bir kez).
// Tablo yoksa null döner ve footer sayacı göstermez.
function visitor_total(): ?int
{
    try {
        return (int) db()->query('SELECT COALESCE(SUM(visitors), 0) FROM visitor_stats')->fetchColumn();
    } catch (Throwable $ex) {
        return null;
    }
}

// Panel için özet: bugün, son 30 gün (bugün dahil), toplam. Tablo yoksa null.
function visitor_summary(): ?array
{
    try {
        $stmt = db()->prepare(
            'SELECT COALESCE(SUM(CASE WHEN day = ? THEN visitors END), 0)   AS today,
                    COALESCE(SUM(CASE WHEN day >= ? THEN visitors END), 0)  AS last30,
                    COALESCE(SUM(visitors), 0)                              AS total,
                    COALESCE(SUM(CASE WHEN day >= ? THEN page_views END), 0) AS views30
               FROM visitor_stats'
        );
        $since = date('Y-m-d', strtotime('-29 days'));
        $stmt->execute([date('Y-m-d'), $since, $since]);
        return array_map('intval', $stmt->fetch());
    } catch (Throwable $ex) {
        return null;
    }
}

// Sayıyı binlik ayraçla yazar: 12345 -> "12 345" (bölünmeyen ince boşluk; tüm dillerde okunur)
function format_count(int $n): string
{
    return number_format($n, 0, '', "\u{202F}");
}
