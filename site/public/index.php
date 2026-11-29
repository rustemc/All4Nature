<?php
// Sitenin TEK giriş kapısı (front controller). Her sayfa isteği buraya gelir
// (.htaccess yönlendirir), adres routes.php listesinde aranır ve ilgili
// app/pages dosyası açılır. Kodun asıl kısmı internete kapalı app/ klasöründe.

// PHP'nin kendi test sunucusu (php -S) için: gerçek dosyaları (CSS, görsel)
// doğrudan versin. Apache/cPanel'de bu satırlar hiç çalışmaz.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

// Bu klasörün (internete açık klasör) yolu. cPanel'de içerik public_html'e konsa da
// yüklenen dosyalar ve CSS/JS doğru yerde aranır (bkz. docs/yayina-alma.md).
define('PUBLIC_DIR', __DIR__);

require dirname(__DIR__) . '/app/bootstrap.php';

$routes = require APP_DIR . '/routes.php';
$path   = current_path();

// Bulunan sayfayı açar: "admin:" ile başlıyorsa paneli, değilse ziyaretçi sayfasını.
function open_route(string $page, array $params = []): void
{
    if (strpos($page, 'admin:') === 0) {
        render_admin(substr($page, 6), $params);
    } else {
        render_page($page, $params);
    }
    exit;
}

// 1) Birebir eşleşen adres var mı? (ör. "about")
if (isset($routes[$path])) {
    open_route($routes[$path]);
}

// 2) Değişkenli adresler (ör. "centers/{slug}", "admin/users/{id}")
// Güvenlik: değişken kısım yalnızca beklenen karakterlerden oluşabilir;
// {slug} küçük harf/rakam/tire, {id} yalnızca rakam.
$placeholders = [
    '\{slug\}' => '(?P<slug>[a-z0-9-]{1,60})',
    '\{id\}'   => '(?P<id>[0-9]{1,9})',
];
foreach ($routes as $pattern => $page) {
    if (strpos($pattern, '{') === false) {
        continue;
    }
    $regex = '#^' . strtr(preg_quote($pattern, '#'), $placeholders) . '$#';
    if (preg_match($regex, $path, $m)) {
        $params = [];
        if (isset($m['slug'])) {
            $params['slug'] = $m['slug'];
        }
        if (isset($m['id'])) {
            $params['id'] = (int) $m['id'];
        }
        open_route($page, $params);
    }
}

// 3) Hiçbiri değilse: 404
not_found();
