<?php
// CSRF koruması (Cross-Site Request Forgery: başka bir sitenin, senin oturumunu
// kullanarak senin adına form göndermesi). Her formda gizli bir "token"
// (oturuma özel rastgele kod) bulunur; gelen formda bu kod yoksa veya
// yanlışsa istek reddedilir.

// Oturuma ait token'ı verir; yoksa üretir.
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        // random_bytes: tahmin edilemeyen, kriptografik olarak güvenli rastgele sayı
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Formun içine konacak gizli alan; şablonda csrf_field() olarak basılır
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

// Gelen POST isteğindeki token doğru mu?
function csrf_valid(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    // hash_equals: iki metni sabit sürede karşılaştırır; böylece saldırgan
    // cevap süresine bakarak token'ı harf harf tahmin edemez
    return is_string($sent) && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $sent);
}

// Token yanlışsa isteği durdurur (400 hatası). Her POST işleminin başında çağrılır.
function csrf_check(): void
{
    if (!csrf_valid()) {
        app_log('WARNING', 'CSRF token mismatch on ' . current_path());
        http_response_code(400);
        // Panel yalnızca İngilizce olduğu için panelde panel metni kullanılır
        $in_admin = current_path() === 'admin' || strpos(current_path(), 'admin/') === 0;
        exit(e($in_admin ? at('common.form_expired') : t('form.expired')));
    }
}
