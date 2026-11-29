<?php
// Her sayfaya eklenen güvenlik başlıkları (HTTP header = tarayıcıya sayfayla birlikte
// giden, ekranda görünmeyen talimatlar). Tarayıcıya "bu sayfada neye izin var"
// söylenir; böylece bir hata olsa bile saldırının etkisi küçülür.
// bootstrap.php her istekte send_security_headers() çağırır.

function send_security_headers(): void
{
    // PHP sürümünü ele veren başlık silinir (saldırgana bilgi vermemek için)
    header_remove('X-Powered-By');

    header('X-Content-Type-Options: nosniff');               // tarayıcı dosya türünü tahmin etmesin
    header('X-Frame-Options: SAMEORIGIN');                  // eski tarayıcılar için: site başka sitelerin içine gömülemesin (clickjacking)
    header('Referrer-Policy: strict-origin-when-cross-origin'); // başka siteye giderken tam adres (ör. şifre sıfırlama kodu) gönderilmesin
    // Site kamera, mikrofon, konum vb. kullanmıyor; sayfaya sızan bir kod da kullanamasın
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
    // Başka bir sitenin açtığı pencere bu sayfaya erişemesin. Tarayıcı bunu yalnızca
    // HTTPS'te dikkate alır; http://...test adresinde konsola gereksiz hata yazmasın diye
    // yalnızca HTTPS'te gönderilir.
    if (is_https()) {
        header('Cross-Origin-Opener-Policy: same-origin');
    }
    header('Content-Security-Policy: ' . content_security_policy());

    // HSTS: tarayıcı bu siteye bundan sonra 1 yıl yalnızca HTTPS ile bağlanır.
    // Yalnızca canlıda ve sayfa zaten HTTPS ile açıldıysa gönderilir; kendi
    // bilgisayarında (http://...test) asla gönderilmez, yoksa Laragon'da site açılmaz.
    // includeSubDomains YOK: alan adının başka alt alan adları etkilenmesin.
    if (config('env') === 'production' && is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

// İçerik Güvenlik Politikası (CSP): tarayıcı yalnızca buradaki yerlerden kod, stil,
// görsel ve font yükler. En önemli etkisi: sayfa İÇİNE yazılmış <script> kodu ve
// onclick="..." gibi satır içi kodlar çalışmaz. Böylece bir yerde metin kaçırma
// (htmlspecialchars) unutulsa bile sızan kod çalışmaz (XSS'e karşı ikinci kat).
// DİKKAT: sayfaya yeni bir dış kaynak (ör. başka bir sitedeki görsel/JS) eklenirse
// buraya da eklenmeli; yoksa tarayıcı onu engeller (konsolda "CSP" hatası görünür).
function content_security_policy(): string
{
    $script  = ["'self'"];
    $connect = ["'self'"];
    $img     = ["'self'", 'data:'];       // data: Bootstrap'in CSS içine gömülü küçük simgeleri (ör. açılır liste oku) için

    // Google Analytics yalnızca config'te ölçüm kimliği varsa izinli olur
    // (o da yalnızca çerez bandında "Accept" denince yüklenir, bkz. main.js)
    if (analytics_id() !== '') {
        $script[]  = 'https://www.googletagmanager.com';
        $connect[] = 'https://*.google-analytics.com';
        $connect[] = 'https://*.analytics.google.com';
        $connect[] = 'https://www.googletagmanager.com';
        $img[]     = 'https://*.google-analytics.com';
        $img[]     = 'https://www.googletagmanager.com';
    }

    $rules = [
        "default-src 'self'",
        'script-src ' . implode(' ', $script),
        "style-src 'self'",
        'img-src ' . implode(' ', $img),
        "font-src 'self'",
        'connect-src ' . implode(' ', $connect),
        "object-src 'none'",              // Flash vb. eklentiler yok
        "base-uri 'self'",                // <base> etiketiyle linkler başka siteye çevrilemesin
        "form-action 'self'",             // formlar yalnızca bu siteye gönderilebilir
        "frame-ancestors 'self'",         // site başka sitelerin içine gömülemez (yeni tarayıcılar)
    ];
    return implode('; ', $rules);
}

// Google Analytics ölçüm kimliği (config.php 'analytics_id'). Yalnızca "G-" ile başlayan
// geçerli bir GA4 kimliği kabul edilir; boş veya hatalı yazılmışsa '' döner ve Analytics
// hiç yüklenmez, CSP de Google adreslerine izin vermez.
function analytics_id(): string
{
    $id = trim((string) config('analytics_id', ''));
    return preg_match('/^G-[A-Z0-9]{4,20}$/', $id) ? $id : '';
}
