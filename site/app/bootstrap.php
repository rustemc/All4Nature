<?php
// Her sayfa isteğinde İLK çalışan dosya. Ayarları okur, hata yönetimini,
// oturumu (session), dil seçimini ve ortak araçları hazırlar.
// public/index.php bu dosyayı çağırır.

define('APP_DIR', __DIR__);
define('LOG_DIR', APP_DIR . '/logs');
// İnternete açık klasör. Normalde public/index.php tanımlar (cPanel'de public_html olabilir);
// tanımlanmamışsa yerel klasör düzeni varsayılır.
if (!defined('PUBLIC_DIR')) {
    define('PUBLIC_DIR', dirname(APP_DIR) . '/public');
}

// --- Ayar dosyası -------------------------------------------------------
if (!is_file(APP_DIR . '/config.php')) {
    http_response_code(500);
    exit('Configuration missing: copy app/config.example.php to app/config.php');
}
$GLOBALS['config'] = require APP_DIR . '/config.php';

// Saat dilimi: "bugün" ve başvuru tarihleri buna göre hesaplanır. Varsayılan Lead
// Partner'ın saati (Türkiye). config.php'de 'timezone' ile değiştirilebilir.
date_default_timezone_set($GLOBALS['config']['timezone'] ?? 'Europe/Istanbul');

require APP_DIR . '/lib/helpers.php';
require APP_DIR . '/lib/security.php';
require APP_DIR . '/lib/db.php';
require APP_DIR . '/lib/lang.php';
require APP_DIR . '/lib/centers.php';
require APP_DIR . '/lib/csrf.php';
require APP_DIR . '/lib/admin.php';
require APP_DIR . '/lib/icons.php';
require APP_DIR . '/lib/auth.php';
require APP_DIR . '/lib/content.php';
require APP_DIR . '/lib/uploads.php';
require APP_DIR . '/lib/visits.php';
require APP_DIR . '/lib/calendar.php';
require APP_DIR . '/lib/news.php';
require APP_DIR . '/lib/resources.php';
require APP_DIR . '/lib/mail.php';
require APP_DIR . '/lib/booking.php';
require APP_DIR . '/lib/booking_admin.php';
require APP_DIR . '/lib/purge.php';
require APP_DIR . '/lib/visitors.php';

// --- Hata yönetimi -------------------------------------------------------
// Güvenlik: ziyaretçiye teknik hata detayı gösterilmez (saldırgana bilgi
// vermemek için). Ayrıntı her zaman logs/app.log dosyasına yazılır.
error_reporting(E_ALL);
ini_set('display_errors', config('env') === 'development' ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', LOG_DIR . '/app.log');

set_exception_handler(function (Throwable $e) {
    app_log('ERROR', get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (config('env') === 'development') {
        echo '<pre>' . e((string) $e) . '</pre>';
    } else {
        // Satır içi stil yok: güvenlik başlığı (CSP) onu zaten engellerdi
        echo '<!doctype html><meta charset="utf-8"><title>Error</title>'
            . '<p>Sorry, something went wrong. Please try again later.</p>';
    }
});

// --- Güvenlik başlıkları -------------------------------------------------
// Ayrıntı ve nedenleri: lib/security.php
send_security_headers();

// --- Oturum (session) ----------------------------------------------------
// Oturum: ziyaretçinin seçtiği dili sayfalar arasında hatırlamak için.
// Güvenlik: HttpOnly = JavaScript çereze erişemez; SameSite=Strict = başka
// sitelerden gelen isteklerde çerez gönderilmez; Secure = yalnızca HTTPS'te.
session_name('a4n_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => config('env') === 'production' || is_https(),   // canlıda her zaman yalnızca HTTPS
    'httponly' => true,
    'samesite' => 'Strict',
]);
ini_set('session.gc_maxlifetime', '3600');            // sunucu oturumu 30 dk hareketsizlik sınırından önce silmesin
ini_set('session.use_strict_mode', '1');                // sahte oturum kimliklerini kabul etme
ini_set('session.use_only_cookies', '1');               // oturum kimliği yalnızca çerezden okunur, adresten (?a4n_session=...) asla
ini_set('session.use_trans_sid', '0');                  // PHP oturum kimliğini linklere eklemesin (adres paylaşılınca oturum çalınmasın)
session_start();

// --- Dil -----------------------------------------------------------------
init_language();
