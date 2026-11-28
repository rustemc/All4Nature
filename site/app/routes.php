<?php
// Adres -> sayfa listesi. Soldaki adres gelince sağdaki sayfa açılır.
//  - 'home' gibi düz isim: app/pages/home.php (ziyaretçi sayfası)
//  - 'admin:users' gibi "admin:" ile başlayan: app/admin/users.php (yönetim paneli)
// Değişken kısımlar: {slug} = küçük harf, rakam, tire; {id} = yalnızca rakam.
// Yeni sayfa eklerken buraya bir satır eklemek yeterli.

return [
    // --- Ziyaretçi sayfaları ---
    ''               => 'home',
    'about'          => 'about',
    'centers'        => 'centers',
    'centers/{slug}' => 'center',
    'partners'       => 'partners',
    'contact'        => 'contact',

    // --- Yönetim paneli (yalnızca İngilizce; sitede linki yok) ---
    'admin'                => 'admin:dashboard',
    'admin/login'          => 'admin:login',
    'admin/logout'         => 'admin:logout',
    'admin/setup'          => 'admin:setup',
    'admin/password'       => 'admin:password',
    'admin/users'          => 'admin:users',
    'admin/users/new'      => 'admin:user_form',
    'admin/users/{id}'     => 'admin:user_form',
];
