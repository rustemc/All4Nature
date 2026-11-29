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
    // AŞAMA 3 ZİYARETÇİ ADRESLERİ
    'calendar'       => 'calendar',
    'events/{id}'    => 'event',
    'news'           => 'news',
    'news/{id}'      => 'news_item',
    'resources'      => 'resources',
    'r/{id}'         => 'resource',     // QR kodlar için 10 yıl değişmeyecek kalıcı adres
    // AŞAMA 4: başvuru ve ziyaret randevusu
    'events/{id}/apply' => 'event_apply',
    'visit'          => 'visit',
    'visit/slots'    => 'visit_slots',  // ziyaret formundaki JS için o günün saatleri (JSON)
    'booking/thanks' => 'booking_thanks',
    'privacy'        => 'privacy',      // aydınlatma metni (privacy notice)

    // --- Yönetim paneli (varsayılan İngilizce, isteğe bağlı tr/bg/ro/ka; sitede linki yok) ---
    'admin'                => 'admin:dashboard',
    'admin/login'          => 'admin:login',
    'admin/logout'         => 'admin:logout',
    'admin/setup'          => 'admin:setup',
    'admin/password'       => 'admin:password',
    'admin/users'          => 'admin:users',
    'admin/users/new'      => 'admin:user_form',
    'admin/users/{id}'     => 'admin:user_form',

    // AŞAMA 3: etkinlikler ve etkinlik türleri
    'admin/events'           => 'admin:events',
    'admin/events/new'       => 'admin:event_form',
    'admin/events/{id}'      => 'admin:event_form',
    'admin/event-types'      => 'admin:event_types',
    'admin/event-types/new'  => 'admin:event_type_form',
    'admin/event-types/{id}' => 'admin:event_type_form',
    // AŞAMA 3: kapalı günler, ziyaret saatleri, merkez bilgileri
    'admin/closed-days'      => 'admin:closed_days',
    'admin/visit-slots'      => 'admin:visit_slots',
    'admin/centers'          => 'admin:centers',
    'admin/centers/{id}'     => 'admin:center_form',
    // AŞAMA 3: haberler
    'admin/news'             => 'admin:news',
    'admin/news/new'         => 'admin:news_form',
    'admin/news/{id}'        => 'admin:news_form',
    // AŞAMA 3: Resources
    'admin/resources'        => 'admin:resources',
    'admin/resources/new'    => 'admin:resource_form',
    'admin/resources/{id}'   => 'admin:resource_form',
    // AŞAMA 4: başvurular (Applications) ve şifre sıfırlama
    'admin/bookings'         => 'admin:bookings',
    'admin/bookings/export'  => 'admin:bookings_export',
    'admin/bookings/{id}'    => 'admin:booking',
    'admin/forgot'           => 'admin:forgot',
    'admin/reset'            => 'admin:reset',
    // AŞAMA 5b: kişisel veri saklama ve periyodik silme (yalnızca site yöneticisi)
    'admin/data-retention'   => 'admin:data_retention',
];
