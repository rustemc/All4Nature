<?php
// Her yerde kullanılan küçük yardımcı fonksiyonlar: ayar okuma, güvenli
// ekrana basma (e), adres üretme (url, asset), log yazma.

// Ayar dosyasından değer okur. Nokta ile iç içe anahtar: config('db.name')
function config(string $key, $default = null)
{
    $value = $GLOBALS['config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

// Güvenlik (XSS): ekrana basılan HER metin bu fonksiyondan geçer.
// <script> gibi karakterleri zararsız hale getirir.
function e($text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Site içi adres üretir: url('centers/mtirala') -> /centers/mtirala
function url(string $path = ''): string
{
    // Güvenlik: baştaki / ve \ işaretleri atılır; "//kotusite.com" veya "/\kotusite.com"
    // gibi başka siteye giden adresler üretilemez
    return '/' . ltrim($path, '/\\');
}

// CSS/JS/görsel adresi. Sonuna dosyanın değişme zamanı eklenir; dosya
// değişince tarayıcı eski kopyayı kullanmaz.
function asset(string $path): string
{
    $file = dirname(APP_DIR) . '/public/assets/' . ltrim($path, '/');
    $version = is_file($file) ? filemtime($file) : 0;
    return '/assets/' . ltrim($path, '/') . '?v=' . $version;
}

// Şu anki adresin yolu, ör. "centers/mtirala" (baştaki/sondaki / olmadan)
function current_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    return trim(rawurldecode((string) $path), '/');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
}

// logs/app.log dosyasına bir satır yazar.
function app_log(string $level, string $message): void
{
    $line = date('Y-m-d H:i:s') . " [$level] " . $message . PHP_EOL;
    @file_put_contents(LOG_DIR . '/app.log', $line, FILE_APPEND | LOCK_EX);
}

// Google Maps linki (gömülü harita yok, ek çerez yok)
function maps_link(string $query): string
{
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($query);
}

// Sayfa şablonunu çağırır. $page: app/pages içindeki dosya adı (uzantısız).
// $params: adresten gelen değerler (ör. merkezin kısa adı).
function render_page(string $page, array $params = []): void
{
    $file = APP_DIR . '/pages/' . $page . '.php';
    // Güvenlik: yalnızca harf/rakam/tire içeren sayfa adları kabul edilir
    if (!preg_match('/^[a-z0-9_-]+$/', $page) || !is_file($file)) {
        $page = '404';
        $file = APP_DIR . '/pages/404.php';
    }
    require $file;
}

// Bulunamadı sayfası
function not_found(): void
{
    http_response_code(404);
    render_page('404');
    exit;
}

// Tarihi seçili dilde gösterir: '2026-12-05' -> "5 December 2026".
// Ay adları dil dosyasından gelir (month.1 ... month.12).
function format_date(string $ymd): string
{
    $ts = strtotime($ymd);
    if ($ts === false) {
        return $ymd;
    }
    return date('j', $ts) . ' ' . t('month.' . date('n', $ts)) . ' ' . date('Y', $ts);
}

// Saat gösterimi: '09:30:00' -> '09:30' (boşsa boş metin)
function format_time(?string $time): string
{
    return $time ? substr($time, 0, 5) : '';
}

// Uzun metnin kısa özeti (ör. kartlarda ilk 180 karakter). Kelimenin ortasından
// kesmemeye çalışır; mb_ fonksiyonları Gürcüce gibi çok baytlı harfleri bölmez.
function excerpt(string $text, int $max = 180): string
{
    $text = trim((string) preg_replace('/\s+/u', ' ', $text));
    if (mb_strlen($text) <= $max) {
        return $text;
    }
    $cut = mb_substr($text, 0, $max);
    $space = mb_strrpos($cut, ' ');
    if ($space !== false && $space > $max * 0.6) {
        $cut = mb_substr($cut, 0, $space);
    }
    return rtrim($cut, " ,.;:-") . '…';
}

// Formdan gelen metin geçerli UTF-8 mi? Değilse boş sayılır. (Bozuk karakterler
// veritabanında hata verir; ziyaretçi teknik hata görmesin diye baştan elenir.)
function clean_utf8(string $value): string
{
    return mb_check_encoding($value, 'UTF-8') ? $value : '';
}

// Tarih doğrulama: "2026-12-05" biçiminde gerçek bir gün mü?
function valid_date(string $value): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $value);
    // Yıl 2000-2100 arasında olmalı (yanlışlıkla 0026 veya 9999 yazılmasın)
    return $d !== false && $d->format('Y-m-d') === $value
        && (int) $d->format('Y') >= 2000 && (int) $d->format('Y') <= 2100;
}

// Saat doğrulama: "09:30" biçimi (00:00 - 23:59)
function valid_time(string $value): bool
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value);
}
