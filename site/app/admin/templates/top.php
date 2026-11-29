<?php
// Panel sayfalarının üst kısmı: <head>, üst çubuk, sol menü.
// Sayfa bunu çağırmadan önce $title (sayfa başlığı) ve $active (menüdeki kimlik) ayarlar.
// Giriş sayfası gibi menüsüz sayfalar $bare = true verir.

$title  = $title ?? '';
$active = $active ?? '';
$bare   = $bare ?? false;
$me     = $bare ? null : current_user();

// Menü: [adres, metin anahtarı, kimlik, yalnızca admin mi]
// Döngü değişkenleri $nav_ ile başlar: sayfanın kendi $id gibi değişkenlerini ezmesin.
// Sonraki aşamalarda yeni bölümler buraya eklenir.
$admin_nav = [
    ['admin',          'nav.dashboard', 'dashboard', false],
    ['admin/bookings',    'nav.bookings',    'bookings',    false],
    ['admin/events',      'nav.events',      'events',      false],
    ['admin/closed-days', 'nav.closed_days', 'closed_days', false],
    ['admin/visit-slots', 'nav.visit_slots', 'visit_slots', false],
    ['admin/news',        'nav.news',        'news',        false],
    ['admin/resources',   'nav.resources',   'resources',   false],
    ['admin/centers',     'nav.centers',     'centers',     false],
    ['admin/event-types', 'nav.event_types', 'event_types', true],
    ['admin/users',    'nav.users',     'users',     true],
    ['admin/data-retention', 'nav.retention', 'retention', true],
    ['admin/password', 'nav.password',  'password',  false],
];
$flash = take_flash();
// Menüde "Applications" yanındaki rozet: kullanıcının görebildiği yeni (açılmamış) başvuru sayısı
$nav_new_bookings = $me ? booking_new_count() : 0;
?>
<!doctype html>
<html lang="<?= e(admin_lang()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="only light">
    <title><?= e(($title !== '' ? $title . ' | ' : '') . at('panel.name')) ?></title>
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/css/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin">
<a class="visually-hidden-focusable skip-link" href="#main"><?= e(at('panel.skip')) ?></a>

<header class="admin-top">
    <div class="admin-top-inner">
        <a class="admin-brand" href="<?= e(url('admin')) ?>">
            <img src="<?= e(asset('img/logo-programme-all4nature.jpg')) ?>"
                 alt="Interreg NEXT Black Sea Basin, Co-funded by the European Union | All4Nature"
                 width="1094" height="236">
            <span><?= e(at('panel.name')) ?></span>
        </a>
        <div class="admin-top-actions">
            <!-- Dil düğmesi: giriş sayfasında da görünür. Seçim yalnızca bu tarayıcıda (oturumda)
                 kalır; hesaba kaydedilmez. -->
            <div class="dropdown admin-lang">
                <button class="btn btn-ghost btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown"
                        aria-expanded="false" aria-label="<?= e(at('panel.language')) ?>">
                    <?= admin_icon('language') ?><?= e(strtoupper(admin_lang())) ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <?php foreach (LANGUAGES as $code => $name): ?>
                        <li>
                            <a class="dropdown-item<?= $code === admin_lang() ? ' active' : '' ?>"
                               href="<?= e(admin_lang_url($code)) ?>" lang="<?= e($code) ?>" hreflang="<?= e($code) ?>"
                               <?= $code === admin_lang() ? 'aria-current="true"' : '' ?>><?= e($name) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php if ($me): ?>
                <a class="btn btn-ghost btn-sm admin-btn-icon" href="<?= e(url('')) ?>" target="_blank" rel="noopener">
                    <?= admin_icon('external') ?><span class="d-none d-sm-inline"><?= e(at('panel.view_site')) ?></span>
                    <span class="visually-hidden d-sm-none"><?= e(at('panel.view_site')) ?></span>
                </a>
                <span class="admin-user d-none d-lg-flex" title="<?= e(at('panel.signed_in_as', ['name' => user_display_name($me)])) ?>">
                    <span class="admin-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr(user_display_name($me), 0, 1))) ?></span>
                    <span class="visually-hidden"><?= e(at('panel.signed_in_as', ['name' => user_display_name($me)])) ?></span>
                    <span aria-hidden="true"><?= e(user_display_name($me)) ?></span>
                </span>
                <button class="btn btn-accent btn-sm admin-btn-icon d-lg-none" type="button"
                        data-bs-toggle="collapse" data-bs-target="#adminNav" aria-controls="adminNav"
                        aria-expanded="false" aria-label="<?= e(at('panel.menu')) ?>"><?= admin_icon('menu') ?><span class="d-none d-sm-inline"><?= e(at('panel.menu')) ?></span></button>
            <?php endif; ?>
        </div>
    </div>
</header>

<div class="admin-body<?= $bare ? ' admin-bare' : '' ?>">
    <?php if ($me): ?>
        <nav class="admin-nav collapse d-lg-block" id="adminNav" aria-label="<?= e(at('panel.menu')) ?>">
            <ul class="list-unstyled mb-0">
                <?php foreach ($admin_nav as [$nav_path, $nav_label, $nav_id, $nav_admin_only]): ?>
                    <?php if ($nav_admin_only && $me['role'] !== 'admin') { continue; } ?>
                    <li>
                        <a href="<?= e(url($nav_path)) ?>" class="<?= $active === $nav_id ? 'active' : '' ?>"
                           <?= $active === $nav_id ? 'aria-current="page"' : '' ?>><?= admin_icon($nav_id) ?><?= e(at($nav_label)) ?><?php if ($nav_id === 'bookings' && $nav_new_bookings > 0): ?>
                            <span class="admin-nav-badge"><?= $nav_new_bookings ?><span class="visually-hidden"> <?= e(at('bookings.new_suffix')) ?></span></span>
                        <?php endif; ?></a>
                    </li>
                <?php endforeach; ?>
                <li class="admin-nav-end">
                    <!-- Çıkış POST ile yapılır (CSRF korumalı): başka bir site
                         gizli bir linkle seni panelden çıkaramaz -->
                    <form method="post" action="<?= e(url('admin/logout')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="admin-nav-logout"><?= admin_icon('logout') ?><?= e(at('nav.logout')) ?></button>
                    </form>
                </li>
            </ul>
        </nav>
    <?php endif; ?>

    <main id="main" class="admin-main">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div>
        <?php endif; ?>
