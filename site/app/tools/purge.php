<?php
// Kişisel veri periyodik silme betiği (KVKK). Komut satırından veya cron'dan çalışır:
//   php app/tools/purge.php          DENEME (dry run): hiçbir şey silinmez, yalnızca ne silineceğini yazar
//   php app/tools/purge.php --run    GERÇEK çalıştırma: onaysızları siler, onaylıların iletişim bilgisini
//                                    silip arşive alır, anonim sayıları ve silme kaydını yazar
// cPanel cron (ayda bir, ör. her ayın 1'i 03:00): php /home/KULLANICI/.../app/tools/purge.php --run
// Web'den çalışmaz (app/ klasörü internete kapalı; ayrıca aşağıdaki kontrol).

if (PHP_SAPI !== 'cli') {
    exit('Run from command line only.');
}

// Sitenin bootstrap.php'si oturum ve güvenlik başlıkları da açar; komut satırında bunlar
// gereksiz. Yalnızca ayarlar, yardımcılar, veritabanı ve silme fonksiyonları yüklenir.
define('APP_DIR', dirname(__DIR__));
define('LOG_DIR', APP_DIR . '/logs');
if (!is_file(APP_DIR . '/config.php')) {
    fwrite(STDERR, "Configuration missing: copy app/config.example.php to app/config.php\n");
    exit(1);
}
$GLOBALS['config'] = require APP_DIR . '/config.php';
date_default_timezone_set($GLOBALS['config']['timezone'] ?? 'Europe/Istanbul');
require APP_DIR . '/lib/helpers.php';
require APP_DIR . '/lib/db.php';
require APP_DIR . '/lib/purge.php';
require APP_DIR . '/lib/visitors.php';

$run = in_array('--run', $argv, true);

try {
    $r = purge_run(!$run, 'cron');
} catch (Throwable $ex) {
    // Ayrıntı log'a; ekranda kısa mesaj (cron e-postasına teknik detay gitmesin)
    app_log('ERROR', 'Purge failed: ' . get_class($ex) . ': ' . $ex->getMessage());
    fwrite(STDERR, "Purge FAILED. Nothing was deleted. Details: app/logs/app.log\n");
    exit(1);
}

echo ($r['dry_run'] ? "DRY RUN (nothing deleted). Add --run to delete.\n" : "PURGE DONE.\n");
echo 'Rule: applications whose event/visit date is before ' . $r['cutoff']
    . ' (kept ' . $r['keep_days'] . " days after the date)\n";
$will = $r['dry_run'] ? 'will be ' : '';
echo 'Not confirmed / cancelled, ' . $will . 'deleted completely: ' . $r['deleted'] . "\n";
echo 'Confirmed, ' . $will . 'archived (phone, email, city, notes removed; name, date, participants kept until '
    . $r['archive_until'] . '): ' . $r['archived'] . "\n";
echo 'Deleted from archive (archive date passed): ' . $r['archive_deleted'] . "\n";
echo "Per center (deleted + archived):\n";
foreach ($r['by_center'] as $center_id => $n) {
    echo '  center #' . $center_id . ': ' . $n . "\n";
}
echo 'Deletion log entries older than ' . PURGE_LOG_KEEP_YEARS . ' years: ' . $r['logs_removed'] . "\n";
echo 'Expired password reset links: ' . $r['resets_removed'] . "\n";

// Ziyaretçi sayacının önceki günlere ait geçici özetleri (normalde ertesi günün ilk
// ziyaretinde silinir; site hiç ziyaret edilmediyse burada temizlenir)
if ($run) {
    try {
        echo 'Old visitor counter codes removed: ' . visitor_cleanup(date('Y-m-d')) . "\n";
    } catch (Throwable $ex) {
        app_log('WARNING', 'Visitor cleanup: ' . $ex->getMessage());   // tablo yoksa (güncelleme çalıştırılmadıysa) sorun değil
    }
}
exit(0);
