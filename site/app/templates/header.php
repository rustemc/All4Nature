<?php
// Her sayfanın üst kısmı: <head>, logo, menü, dil seçici, "Book a visit" butonu.
// Sayfa dosyası bunu çağırmadan önce $page_title ve $active_nav değişkenlerini ayarlar.

$page_title = $page_title ?? '';
$active_nav = $active_nav ?? '';
$full_title = $page_title !== '' ? $page_title . ' | ' . t('site.name') : t('site.name') . ' – ' . t('site.title');

// Menü: [adres, metin anahtarı, menüdeki kimlik]
$nav_items = [
    ['',         'nav.home',     'home'],
    ['about',    'nav.about',    'about'],
    ['centers',  'nav.centers',  'centers'],
    ['calendar', 'nav.calendar', 'calendar'],
    ['news',     'nav.news',     'news'],
    ['resources','nav.resources','resources'],
    ['partners', 'nav.partners', 'partners'],
    ['contact',  'nav.contact',  'contact'],
];
?>
<!doctype html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Site yalnızca açık renkli: tarayıcının "zorla karanlık mod" özelliği logoyu bozmasın
         (Interreg kuralı: logo açık zeminde durur) -->
    <meta name="color-scheme" content="only light">
    <title><?= e($full_title) ?></title>
    <meta name="description" content="<?= e(t('site.title')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/css/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
<a class="visually-hidden-focusable skip-link" href="#main"><?= e(t('skip_to_content')) ?></a>

<header class="site-header">
    <nav class="navbar navbar-expand-xl">
        <div class="container">
            <!-- Program logosu + All4Nature logosu birlikte (Interreg kuralı: ayrı kullanılmaz) -->
            <a class="navbar-brand" href="<?= e(url('')) ?>" aria-label="<?= e(t('home_link_label')) ?>">
                <img src="<?= e(asset('img/logo-programme-all4nature.jpg')) ?>"
                     alt="Interreg NEXT Black Sea Basin, Co-funded by the European Union | All4Nature"
                     width="1094" height="236" class="site-logo">
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="<?= e(t('nav.menu')) ?>">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-auto align-items-xl-center">
                    <?php foreach ($nav_items as [$path, $label, $id]): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $active_nav === $id ? ' active' : '' ?>"
                               href="<?= e(url($path)) ?>"<?= $active_nav === $id ? ' aria-current="page"' : '' ?>>
                                <?= e(t($label)) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>

                    <!-- Dil seçici -->
                    <li class="nav-item dropdown">
                        <button class="nav-link dropdown-toggle lang-toggle" type="button" data-bs-toggle="dropdown"
                                aria-expanded="false" aria-label="<?= e(t('language')) ?>">
                            <?= e(strtoupper(current_lang())) ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php foreach (LANGUAGES as $code => $name): ?>
                                <li>
                                    <a class="dropdown-item<?= $code === current_lang() ? ' active' : '' ?>"
                                       href="<?= e(lang_url($code)) ?>" lang="<?= e($code) ?>" hreflang="<?= e($code) ?>">
                                        <?= e($name) ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>

                    <li class="nav-item ms-xl-2 mt-2 mt-xl-0">
                        <!-- Ziyaret randevusu formu -->
                        <a class="btn btn-accent<?= $active_nav === 'visit' ? ' active' : '' ?>" href="<?= e(url('visit')) ?>"<?= $active_nav === 'visit' ? ' aria-current="page"' : '' ?>><?= e(t('nav.book')) ?></a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
</header>

<main id="main">
