<?php
// Tek merkezin sayfası: /centers/{slug}. Merkez bulunamazsa 404.
// Yaklaşan etkinlikler ve "Book a visit" formu Aşama 3-4'te eklenecek.

$center = get_center_by_slug($params['slug'] ?? '');
if ($center === null) {
    not_found();
}

$page_title = $center['name'];
$active_nav = 'centers';

require APP_DIR . '/templates/header.php';
?>
<section class="page-head">
    <div class="container">
        <a href="<?= e(url('centers')) ?>" class="back-link"><?= e(t('centers.back')) ?></a>
        <p class="center-country mt-3"><?= e(t('country.' . $center['country'])) ?></p>
        <h1><?= e($center['name']) ?></h1>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-7">
                <?php if (!empty($center['description'])): ?>
                    <!-- nl2br: açıklamadaki satır sonlarını korur; e() önce çalıştığı için güvenli -->
                    <p><?= nl2br(e($center['description'])) ?></p>
                <?php endif; ?>
                <h2 class="h4"><?= e(t('centers.upcoming')) ?></h2>
                <p class="text-muted-strong"><?= e(t('centers.upcoming_soon')) ?></p>
            </div>
            <div class="col-lg-5">
                <div class="info-panel">
                    <dl class="center-meta mb-3">
                        <dt><?= e(t('centers.partner')) ?></dt>
                        <dd><?= e($center['partner_name']) ?></dd>
                        <?php if ($center['accommodation_capacity'] !== null): ?>
                            <dt><?= e(t('centers.capacity')) ?></dt>
                            <dd><?= e(t('centers.capacity_value', ['n' => (int) $center['accommodation_capacity']])) ?></dd>
                        <?php endif; ?>
                        <?php if (!empty($center['phone'])): ?>
                            <dt><?= e(t('contact.phone')) ?></dt>
                            <dd><?= e($center['phone']) ?></dd>
                        <?php endif; ?>
                        <?php if (!empty($center['email'])): ?>
                            <dt><?= e(t('contact.email')) ?></dt>
                            <dd><a href="mailto:<?= e($center['email']) ?>"><?= e($center['email']) ?></a></dd>
                        <?php endif; ?>
                    </dl>
                    <a class="btn btn-outline-primary" href="<?= e(maps_link($center['maps_query'])) ?>" target="_blank" rel="noopener">
                        <?= e(t('centers.map')) ?><span class="visually-hidden"> <?= e(t('opens_new_tab')) ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
