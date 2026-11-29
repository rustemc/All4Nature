<?php
// Örnek ayar dosyası. Bu dosyayı aynı klasöre "config.php" adıyla KOPYALA
// ve kendi bilgilerini yaz. config.php depoya girmez (.gitignore); şifreler
// yalnızca orada durur.

return [
    // 'development' (kendi bilgisayarın) veya 'production' (canlı site).
    // production'da hatalar ekrana basılmaz, yalnızca logs/app.log'a yazılır.
    // Güvenlik: varsayılan 'production'; dosya unutulup canlıya böyle kopyalansa da
    // ziyaretçi teknik hata görmez. Kendi bilgisayarında 'development' yapabilirsin.
    'env' => 'production',

    // Sitenin tam adresi (sonunda / yok). E-postalardaki linkler için kullanılır.
    'base_url' => 'http://all4nature.test',

    // Saat dilimi: "bugün", başvuru başlangıç/bitiş tarihleri buna göre hesaplanır.
    'timezone' => 'Europe/Istanbul',

    // Gizli anahtar: en az 32 karakterlik, rastgele, kimsenin bilmediği bir metin.
    // Ne işe yarar: (1) giriş denemelerinde IP adresi bununla karıştırılıp tek yönlü
    // özetlenir, IP'nin kendisi saklanmaz; (2) ilk yönetici hesabı açılırken
    // (/admin/setup) bu anahtar sorulur, böylece siteyi ilk bulan kişi admin olamaz.
    // Canlı sitede yerelden FARKLI bir anahtar kullan. Değiştirmen gereken tek yer burası.
    'app_key' => 'BURAYA-EN-AZ-32-KARAKTERLIK-RASTGELE-BIR-METIN-YAZ',

    // Veritabanı bağlantısı. Laragon'da kullanıcı "root", şifre boştur.
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'all4nature',
        'user'    => 'root',
        'pass'    => '',
    ],

    // E-posta. 'log' = gerçek gönderim yok, gönderilecek e-postalar logs/mail.log
    // dosyasına yazılır (kendi bilgisayarında böyle kalsın). Canlıda 'smtp' olacak ve
    // hosting firmasının SMTP bilgileri yazılacak. port: 587 (STARTTLS) veya 465 (SSL).
    // from: gönderen adres, ör. noreply@alanadi.org (sitenin alan adından olmalı).
    'mail' => [
        'mode'      => 'log',
        'host'      => '',
        'port'      => 587,
        'user'      => '',
        'pass'      => '',
        'from'      => '',
        'from_name' => 'All4Nature',
    ],

    // Google Analytics ölçüm kimliği (ör. G-XXXXXXX). Boşsa veya "G-" ile başlamıyorsa Analytics hiç
    // yüklenmez. Doluysa da yalnızca ziyaretçi çerez bandında "Accept" derse yüklenir.
    'analytics_id' => '',

    // Sosyal medya hesapları. Boşsa footer'daki "Follow us" şeridi görünmez.
    // Örnek: 'facebook' => 'https://www.facebook.com/...'
    'social' => [],

    // Kişisel veri saklama (KVKK, ayrıntı docs/kararlar.md). Etkinlik/ziyaret tarihinden kaç gün
    // sonra telefon, e-posta, şehir ve notlar silinir (en fazla 150; ayda bir cron ile en geç 6 ay).
    'purge_keep_days' => 150,
    // Onaylı başvuruların ad + tarih kaydı (denetim arşivi) bu güne kadar tutulur, sonra silinir.
    // Kesin süreyi JTS'ye sorup buraya yaz (YYYY-AA-GG).
    'archive_until' => '2033-12-31',
];
