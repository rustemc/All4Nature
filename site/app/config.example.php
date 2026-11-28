<?php
// Örnek ayar dosyası. Bu dosyayı aynı klasöre "config.php" adıyla KOPYALA
// ve kendi bilgilerini yaz. config.php depoya girmez (.gitignore); şifreler
// yalnızca orada durur.

return [
    // 'development' (kendi bilgisayarın) veya 'production' (canlı site).
    // production'da hatalar ekrana basılmaz, yalnızca logs/app.log'a yazılır.
    'env' => 'development',

    // Sitenin tam adresi (sonunda / yok). E-postalardaki linkler için kullanılır.
    'base_url' => 'http://all4nature.test',

    // Veritabanı bağlantısı. Laragon'da kullanıcı "root", şifre boştur.
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'all4nature',
        'user'    => 'root',
        'pass'    => '',
    ],

    // E-posta (Aşama 4'te kullanılacak). 'log' = gerçek gönderim yok,
    // logs/mail.log dosyasına yazılır. Canlıda 'smtp' olacak.
    'mail' => [
        'mode'      => 'log',
        'host'      => '',
        'port'      => 587,
        'user'      => '',
        'pass'      => '',
        'from'      => '',
        'from_name' => 'All4Nature',
    ],

    // Google Analytics ölçüm kimliği (ör. G-XXXXXXX). Boşsa Analytics hiç yüklenmez.
    'analytics_id' => '',

    // Sosyal medya hesapları. Boşsa footer'daki "Follow us" şeridi görünmez.
    // Örnek: 'facebook' => 'https://www.facebook.com/...'
    'social' => [],
];
