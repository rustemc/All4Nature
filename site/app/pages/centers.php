<?php
// "Nature Centers" sayfası: 5 merkezin kart listesi. Bilgiler veritabanından
// (centers tablosu) gelir; yönetim panelinden güncellenebilecek.

$page_title = t('centers.title');
$active_nav = 'centers';
$centers = get_centers();

require APP_DIR . '/templates/header.php';
?>
<section class="page-head">
    <div class="container">
        <h1><?= e(t('centers.title')) ?></h1>
        <p class="lead"><?= e(t('centers.intro')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row g-4">
            <?php foreach ($centers as $c): ?>
                <div class="col-md-6 col-lg-4">
                    <article class="center-card h-100">
                        <p class="center-country"><?= e(t('country.' . $c['country'])) ?></p>
                        <h2 class="h5"><a href="<?= e(url('centers/' . $c['slug'])) ?>"><?= e($c['name']) ?></a></h2>
                        <dl class="center-meta">
                            <dt><?= e(t('centers.partner')) ?></dt>
                            <dd><?= e($c['partner_name']) ?></dd>
                            <?php if ($c['accommodation_capacity'] !== null): ?>
                                <dt><?= e(t('centers.capacity')) ?></dt>
                                <dd><?= e(t('centers.capacity_value', ['n' => (int) $c['accommodation_capacity']])) ?></dd>
                            <?php endif; ?>
                        </dl>
                        <div class="d-flex flex-wrap gap-3 mt-auto">
                            <a href="<?= e(url('centers/' . $c['slug'])) ?>" class="link-arrow"><?= e(t('centers.details')) ?></a>
                            <a href="<?= e(maps_link($c['maps_query'])) ?>" target="_blank" rel="noopener">
                                <?= e(t('centers.map')) ?><span class="visually-hidden"> <?= e(t('opens_new_tab')) ?></span>
                            </a>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
