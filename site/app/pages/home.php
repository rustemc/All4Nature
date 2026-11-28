<?php
// Ana sayfa. Sade tutuldu (Rüstem'in isteği): başlık + Karadeniz haritası,
// proje künyesi (Interreg zorunluluğu: amaç ve program desteği görünür olmalı),
// proje özeti ve merkez listesi.
// Yaklaşan etkinlikler ve son haberler Aşama 3'te eklenecek.

$page_title = '';
$active_nav = 'home';
$centers = get_centers();

// Dört ana tema (broşürdeki dört başlık) ve küçük çizgi simgeleri (SVG)
$themes = [
    ['home.pillar1', '<path d="M12 21c-5-2-8-6-8-11 4 0 7 1 8 4 1-3 4-4 8-4 0 5-3 9-8 11z"/><path d="M12 21V12"/>'],
    ['home.pillar2', '<path d="M3 5h7a2 2 0 0 1 2 2v13a2 2 0 0 0-2-2H3z"/><path d="M21 5h-7a2 2 0 0 0-2 2v13a2 2 0 0 1 2-2h7z"/>'],
    ['home.pillar3', '<circle cx="12" cy="5" r="2.5"/><circle cx="5" cy="18" r="2.5"/><circle cx="19" cy="18" r="2.5"/><path d="M10.8 7.2 6.2 15.8M13.2 7.2l4.6 8.6M7.5 18h9"/>'],
    ['home.pillar4', '<path d="M2 12h5l3-3 4 4 3-3h5"/><path d="M7 12l3 3 2-2"/><path d="M2 7h4M18 7h4"/>'],
];

require APP_DIR . '/templates/header.php';
?>
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-5">
                <h1 class="hero-title"><?= e(t('site.name')) ?></h1>
                <p class="hero-subtitle"><?= e(t('site.title')) ?></p>
                <p class="hero-lead"><?= e(t('home.lead')) ?></p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a class="btn btn-accent btn-lg" href="<?= e(url('centers')) ?>"><?= e(t('home.cta_centers')) ?></a>
                    <a class="btn btn-ghost btn-lg" href="<?= e(url('about')) ?>"><?= e(t('home.cta_about')) ?></a>
                </div>
            </div>
            <div class="col-lg-7">
                <?php require APP_DIR . '/templates/black_sea_map.php'; ?>
            </div>
        </div>
    </div>
</section>

<!-- Proje künyesi -->
<section class="facts" aria-label="<?= e(t('home.facts_label')) ?>">
    <div class="container">
        <dl class="facts-list">
            <div><dt><?= e(t('home.fact_id')) ?></dt><dd>BSB00963</dd></div>
            <div><dt><?= e(t('home.fact_duration')) ?></dt><dd>11/04/2026 – 10/04/2028</dd></div>
            <div><dt><?= e(t('home.fact_partners')) ?></dt><dd><?= e(t('home.fact_partners_value')) ?></dd></div>
            <div><dt><?= e(t('home.fact_priority')) ?></dt><dd><?= e(t('home.fact_priority_value')) ?></dd></div>
        </dl>
        <p class="facts-budget"><?= e(t('home.budget', ['total' => '1.419.207,76', 'eu' => '1.277.286,97'])) ?></p>
    </div>
</section>

<!-- Proje özeti + dört tema -->
<section class="section">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-7">
                <h2 class="section-title"><?= e(t('about.project')) ?></h2>
                <p class="intro-text"><?= e(t('home.intro_rest')) ?></p>
                <a href="<?= e(url('about')) ?>" class="text-link"><?= e(t('home.cta_about')) ?></a>
            </div>
            <div class="col-lg-5">
                <h2 class="section-title"><?= e(t('home.pillars_title')) ?></h2>
                <ul class="themes">
                    <?php foreach ($themes as [$label, $icon]): ?>
                        <li>
                            <svg class="theme-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor"
                                 stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><?= $icon /* sabit SVG, kullanıcı verisi değil */ ?></svg>
                            <?= e(t($label)) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- Merkezler -->
<section class="section section-paper">
    <div class="container">
        <h2 class="section-title"><?= e(t('home.centers_title')) ?></h2>
        <p class="section-lead"><?= e(t('centers.intro')) ?></p>
        <ul class="center-rows">
            <?php foreach ($centers as $c): ?>
                <li>
                    <a href="<?= e(url('centers/' . $c['slug'])) ?>">
                        <span class="row-country"><?= e(t('country.' . $c['country'])) ?></span>
                        <span class="row-name"><?= e($c['name']) ?></span>
                        <span class="row-partner"><?= e($c['partner_name']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
