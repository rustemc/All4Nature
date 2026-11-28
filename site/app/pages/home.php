<?php
// Ana sayfa: başlık + kısa özet, proje künyesi (Interreg zorunluluğu: amaç
// ve program desteği görünür olmalı), dört ana tema, merkezlere kısa bakış.
// Yaklaşan etkinlikler ve son haberler Aşama 3'te eklenecek.

$page_title = '';
$active_nav = 'home';
$centers = get_centers();

require APP_DIR . '/templates/header.php';
?>
<section class="hero">
    <div class="container">
        <div class="row">
            <div class="col-lg-9 col-xl-8">
                <h1 class="hero-title"><?= e(t('site.name')) ?></h1>
                <p class="hero-subtitle"><?= e(t('site.title')) ?></p>
                <p class="hero-text"><?= e(t('home.intro')) ?></p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a class="btn btn-accent btn-lg" href="<?= e(url('centers')) ?>"><?= e(t('home.cta_centers')) ?></a>
                    <a class="btn btn-outline-primary btn-lg" href="<?= e(url('about')) ?>"><?= e(t('home.cta_about')) ?></a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Proje künyesi şeridi -->
<section class="facts" aria-label="<?= e(t('home.facts_label')) ?>">
    <div class="container">
        <dl class="row g-3 mb-0">
            <div class="col-6 col-lg-3">
                <dt><?= e(t('home.fact_id')) ?></dt>
                <dd>BSB00963</dd>
            </div>
            <div class="col-6 col-lg-3">
                <dt><?= e(t('home.fact_duration')) ?></dt>
                <dd>11/04/2026 – 10/04/2028</dd>
            </div>
            <div class="col-6 col-lg-3">
                <dt><?= e(t('home.fact_partners')) ?></dt>
                <dd><?= e(t('home.fact_partners_value')) ?></dd>
            </div>
            <div class="col-6 col-lg-3">
                <dt><?= e(t('home.fact_priority')) ?></dt>
                <dd><?= e(t('home.fact_priority_value')) ?></dd>
            </div>
        </dl>
        <p class="facts-budget"><?= e(t('home.budget', ['total' => '1.419.207,76', 'eu' => '1.277.286,97'])) ?></p>
    </div>
</section>

<!-- Dört ana tema (broşürdeki dört başlık) -->
<section class="section">
    <div class="container">
        <h2 class="section-title"><?= e(t('home.pillars_title')) ?></h2>
        <ul class="pillars">
            <li><span class="pillar-icon" aria-hidden="true">🌿</span><?= e(t('home.pillar1')) ?></li>
            <li><span class="pillar-icon" aria-hidden="true">📚</span><?= e(t('home.pillar2')) ?></li>
            <li><span class="pillar-icon" aria-hidden="true">🌱</span><?= e(t('home.pillar3')) ?></li>
            <li><span class="pillar-icon" aria-hidden="true">🤝</span><?= e(t('home.pillar4')) ?></li>
        </ul>
    </div>
</section>

<!-- Merkezlere kısa bakış -->
<section class="section section-tint">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <h2 class="section-title mb-0"><?= e(t('home.centers_title')) ?></h2>
            <a href="<?= e(url('centers')) ?>" class="link-arrow"><?= e(t('home.centers_all')) ?></a>
        </div>
        <ul class="center-list">
            <?php foreach ($centers as $c): ?>
                <li>
                    <a href="<?= e(url('centers/' . $c['slug'])) ?>">
                        <span class="center-country"><?= e(t('country.' . $c['country'])) ?></span>
                        <span class="center-name"><?= e($c['name']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
