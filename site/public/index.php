<?php
// Sitenin TEK giriş kapısı (front controller). Her sayfa isteği buraya gelir
// (.htaccess yönlendirir), adres routes.php listesinde aranır ve ilgili
// app/pages dosyası açılır. Kodun asıl kısmı internete kapalı app/ klasöründe.

// PHP'nin kendi test sunucusu (php -S) için: gerçek dosyaları (CSS, görsel)
// doğrudan versin. Apache/cPanel'de bu satırlar hiç çalışmaz.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$routes = require APP_DIR . '/routes.php';
$path   = current_path();

// 1) Birebir eşleşen adres var mı? (ör. "about")
if (isset($routes[$path])) {
    render_page($routes[$path]);
    exit;
}

// 2) Değişkenli adresler (ör. "centers/{slug}")
foreach ($routes as $pattern => $page) {
    if (strpos($pattern, '{slug}') === false) {
        continue;
    }
    // {slug} yalnızca küçük harf, rakam ve tire olabilir (güvenlik: beklenmedik karakter girmesin)
    $regex = '#^' . str_replace('\{slug\}', '([a-z0-9-]{1,60})', preg_quote($pattern, '#')) . '$#';
    if (preg_match($regex, $path, $m)) {
        render_page($page, ['slug' => $m[1]]);
        exit;
    }
}

// 3) Hiçbiri değilse: 404
not_found();
