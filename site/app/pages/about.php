<?php
// "About" sayfası: proje özeti, amaç, hedef kitle, beklenen sonuçlar ve
// program bilgisi. Metinler resmî kaynaklardan birebir (docs/icerik-tr.md).

$page_title = t('about.title');
$active_nav = 'about';
$partners = require APP_DIR . '/data/partners.php';

require APP_DIR . '/templates/header.php';
?>
<section class="page-head">
    <div class="container">
        <h1><?= e(t('about.title')) ?></h1>
        <p class="lead"><?= e(t('site.title')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container narrow">
        <h2><?= e(t('about.project')) ?></h2>
        <p><?= e(t('home.intro')) ?></p>

        <h2><?= e(t('about.objective')) ?></h2>
        <p><?= e(t('about.objective_text')) ?></p>

        <h2><?= e(t('about.audience')) ?></h2>
        <p><?= e(t('about.audience_text')) ?></p>

        <h2><?= e(t('about.results')) ?></h2>
        <ol class="results">
            <li><?= e(t('about.result1')) ?></li>
            <li><?= e(t('about.result2')) ?></li>
        </ol>

        <div class="programme-box">
            <h2><?= e(t('about.programme')) ?></h2>
            <p><?= e(t('about.programme_text')) ?></p>
            <p class="mb-2"><?= e(t('home.budget', ['total' => '1.419.207,76', 'eu' => '1.277.286,97'])) ?></p>
            <p class="mb-0"><strong><?= e(t('about.lead')) ?>:</strong> <?= e($partners[0]['name']) ?></p>
        </div>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
