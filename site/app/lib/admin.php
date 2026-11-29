<?php
// Yönetim paneli için ortak araçlar: panel metinleri (at), panel sayfasını
// açma (render_admin), yönlendirme (redirect), tek seferlik bildirimler (flash).
// Panel yalnızca İngilizcedir; metinler app/lang/admin.php dosyasından gelir.

// Panel metni: at('users.title') -> "Users". {yer} tutucular $replace ile dolar.
// DİKKAT: at() HTML kaçırması yapmaz; ekrana basarken e(at(...)) kullan.
function at(string $key, array $replace = []): string
{
    static $strings = null;
    if ($strings === null) {
        $strings = require APP_DIR . '/lang/admin.php';
    }
    $text = $strings[$key] ?? $key;           // yoksa anahtarın kendisi (eksik fark edilsin)
    foreach ($replace as $name => $value) {
        $text = str_replace('{' . $name . '}', (string) $value, $text);
    }
    return $text;
}

// app/admin içindeki bir panel sayfasını açar. $params: adresten gelen değerler (ör. id).
function render_admin(string $page, array $params = []): void
{
    // Güvenlik: panel sayfaları arama motorlarında görünmesin, tarayıcı önbelleğe almasın
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');

    $file = APP_DIR . '/admin/' . $page . '.php';
    // Güvenlik: yalnızca harf/rakam/alt çizgi/tire içeren sayfa adları kabul edilir
    if (!preg_match('/^[a-z0-9_-]+$/', $page) || !is_file($file)) {
        http_response_code(404);
        $file = APP_DIR . '/admin/not_found.php';
    }
    require $file;
}

// Başka bir site içi adrese gönderir ve çalışmayı durdurur.
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

// Bir sonraki sayfada bir kez gösterilecek bildirim ("Saved." gibi).
// $type: success | danger | info
function flash(string $type, string $text): void
{
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
}

function take_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// Formdan gelen metin alanı (yoksa boş metin). Baştaki/sondaki boşluk silinir.
function post_str(string $name): string
{
    $v = $_POST[$name] ?? '';
    return is_string($v) ? trim(clean_utf8($v)) : '';
}

// Formdan gelen tam sayı (yoksa veya sayı değilse null).
function post_int(string $name): ?int
{
    $v = $_POST[$name] ?? '';
    return (is_string($v) && preg_match('/^\d{1,9}$/', $v)) ? (int) $v : null;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

// Form hatası olan alana Bootstrap'in kırmızı çerçeve sınıfını ekler.
function invalid_class(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' is-invalid' : '';
}

// Alanın altındaki hata metni (yoksa boş). Alan adı yalnızca koddan gelir.
function field_error(array $errors, string $field): string
{
    if (!isset($errors[$field])) {
        return '';
    }
    return '<div class="invalid-feedback d-block" id="' . e($field) . '-error">' . e($errors[$field]) . '</div>';
}
