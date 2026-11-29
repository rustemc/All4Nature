<?php
// "About" sayfası: proje özeti, künye kutusu, amaç, beklenen sonuçlar, merkez ağı
// ve "kimler başvurabilir" bandı. Metinler resmî kaynaklardan birebir (docs/icerik-tr.md);
// yalnızca düzen ana sayfanın tasarım dilinde (kartlar, yeşil bantlar).

$page_title = t('about.title');
$active_nav = 'about';
$partners = require APP_DIR . '/data/partners.php';
$centers  = get_centers();

require APP_DIR . '/templates/header.php';
?>
<section class="page-head">
    <div class="container">
        <h1><?= e(t('about.title')) ?></h1>
        <p class="lead"><?= e(t('site.title')) ?></p>
    </div>
</section>

<!-- Proje özeti + künye kutusu -->
<section class="section about-intro">
    <div class="container">
        <div class="row g-4 g-lg-5 align-items-start">
            <div class="col-lg-7">
                <h2 class="section-title"><?= e(t('about.project')) ?></h2>
                <p class="about-text"><?= e(t('home.intro')) ?></p>
                <h3 class="h5 mt-4"><?= e(t('about.programme')) ?></h3>
                <p class="mb-0"><?= e(t('about.programme_text')) ?></p>
            </div>
            <div class="col-lg-5">
                <aside class="about-facts" aria-label="<?= e(t('home.facts_label')) ?>">
                    <dl class="mb-0">
                        <div><dt><?= e(t('home.fact_id')) ?></dt><dd>BSB00963</dd></div>
                        <div><dt><?= e(t('home.fact_duration')) ?></dt><dd>11/04/2026 – 10/04/2028</dd></div>
                        <div><dt><?= e(t('home.fact_partners')) ?></dt><dd><?= e(t('home.fact_partners_value')) ?></dd></div>
                        <div><dt><?= e(t('home.fact_priority')) ?></dt><dd><?= e(t('home.fact_priority_value')) ?></dd></div>
                        <div><dt><?= e(t('about.fact_budget')) ?></dt><dd>1.419.207,76 EUR</dd></div>
                        <div><dt><?= e(t('about.fact_eu')) ?></dt><dd>1.277.286,97 EUR</dd></div>
                        <div class="about-facts-wide"><dt><?= e(t('about.lead')) ?></dt><dd><?= e($partners[0]['name']) ?></dd></div>
                    </dl>
                </aside>
            </div>
        </div>
    </div>
</section>

<!-- Amaç: açık yeşil-gri bant, büyük yazı -->
<section class="about-band">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-3">
                <h2 class="section-title mb-0"><?= e(t('about.objective')) ?></h2>
            </div>
            <div class="col-lg-9">
                <p class="about-objective"><?= e(t('about.objective_text')) ?></p>
            </div>
        </div>
    </div>
</section>

<!-- Beklenen sonuçlar: numaralı iki kart -->
<section class="section">
    <div class="container">
        <h2 class="section-title"><?= e(t('about.results')) ?></h2>
        <ol class="row g-4 list-unstyled about-results">
            <?php foreach (['about.result1', 'about.result2'] as $i => $key): ?>
                <li class="col-lg-6">
                    <div class="about-result">
                        <span class="about-result-number" aria-hidden="true"><?= sprintf('%02d', $i + 1) ?></span>
                        <p class="mb-0"><?= e(t($key)) ?></p>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<!-- Save Nature ağı: beş merkez, her biri kendi sayfasına gider -->
<?php if ($centers): ?>
    <section class="section pt-0">
        <div class="container">
            <h2 class="section-title"><?= e(t('home.centers_title')) ?></h2>
            <p class="section-lead"><?= e(t('centers.intro')) ?></p>
            <ul class="about-network list-unstyled">
                <?php foreach ($centers as $c): ?>
                    <li>
                        <a href="<?= e(url('centers/' . $c['slug'])) ?>">
                            <span class="about-network-country"><?= e(t('country.' . $c['country'])) ?></span>
                            <span class="about-network-name"><?= e($c['name']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>
<?php endif; ?>

<!-- Kimler başvurabilir: koyu yeşil bant + düğmeler -->
<section class="about-cta">
    <div class="container">
        <div class="about-cta-inner">
            <div>
                <h2><?= e(t('about.audience')) ?></h2>
                <p class="mb-0"><?= e(t('about.audience_text')) ?></p>
            </div>
            <div class="about-cta-actions">
                <a class="btn btn-leaf btn-lg" href="<?= e(url('calendar')) ?>"><?= e(t('calendar.see_calendar')) ?></a>
                <a class="btn btn-light-ghost btn-lg" href="<?= e(url('centers')) ?>"><?= e(t('home.cta_centers')) ?></a>
            </div>
        </div>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
