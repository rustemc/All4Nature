<?php
// "Partners" sayfası: 6 ortağın resmî adı, ülkesi, rolü ve web sitesi.
// Her kartın üstünde ortağın logosu (data/partners.php 'logo').

$page_title = t('partners.title');
$active_nav = 'partners';
$partners = require APP_DIR . '/data/partners.php';

require APP_DIR . '/templates/header.php';
?>
<section class="page-head">
    <div class="container">
        <h1><?= e(t('partners.title')) ?></h1>
        <p class="lead"><?= e(t('partners.intro')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row g-4">
            <?php foreach ($partners as $p): ?>
                <div class="col-md-6">
                    <article class="partner-card h-100<?= $p['role'] === 'lead' ? ' is-lead' : '' ?>">
                        <?php [$logo, $lw, $lh] = $p['logo']; ?>
                        <!-- alt="": logonun yanında kurumun adı zaten yazılı, ekran okuyucu iki kez okumasın -->
                        <div class="partner-logo"><img src="<?= e(asset($logo)) ?>" alt="" width="<?= (int) $lw ?>" height="<?= (int) $lh ?>"></div>
                        <p class="partner-role"><?= e(t($p['role'] === 'lead' ? 'partners.lead' : 'partners.partner')) ?></p>
                        <h2 class="h5"><?= e($p['name']) ?></h2>
                        <p class="mb-3"><?= e(t('country.' . $p['country'])) ?> · <?= e($p['city']) ?></p>
                        <a href="<?= e($p['website']) ?>" target="_blank" rel="noopener" class="link-arrow">
                            <?= e(t('partners.website')) ?><span class="visually-hidden"> <?= e(t('opens_new_tab')) ?></span>
                        </a>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
