<?php
// Tek merkezin sayfası: /centers/{slug}. Merkez bulunamazsa 404.
// Altında bu merkezin yaklaşan etkinlikleri listelenir. "Book a visit" düğmesi ziyaret
// randevusu formunu bu merkez seçili olarak açar.

$center = get_center_by_slug($params['slug'] ?? '');
if ($center === null) {
    not_found();
}

$upcoming = calendar_upcoming_events((int) $center['id'], 5);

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
        <!-- g-4 g-lg-5: telefonda daha dar boşluk: g-5 kenardan taşıp yatay kaydırma çıkarıyordu -->
        <div class="row g-4 g-lg-5">
            <div class="col-lg-7">
                <?php if (!empty($center['description'])): ?>
                    <!-- nl2br: açıklamadaki satır sonlarını korur; e() önce çalıştığı için güvenli -->
                    <p><?= nl2br(e($center['description'])) ?></p>
                <?php endif; ?>
                <!-- Bu merkezin yaklaşan etkinlikleri (en fazla 5; tamamı takvimde) -->
                <h2 class="h4 mt-4"><?= e(t('centers.upcoming')) ?></h2>
                <?php if (!$upcoming): ?>
                    <p class="text-muted-strong"><?= e(t('calendar.center_empty')) ?></p>
                <?php else: ?>
                    <div class="event-list event-list-compact">
                        <?php foreach ($upcoming as $ev): $card_heading = 'h3'; $card_show_center = false; ?>
                            <?php require APP_DIR . '/templates/event_card.php'; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <a class="link-arrow" href="<?= e(calendar_url(['center' => $center['slug']])) ?>"><?= e(t('calendar.center_calendar')) ?></a>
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
                        <?php if (!empty($center['address'])): ?>
                            <dt><?= e(t('contact.address')) ?></dt>
                            <dd><?= e($center['address']) ?></dd>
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
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-accent" href="<?= e(url('visit') . '?center=' . rawurlencode($center['slug'])) ?>"><?= e(t('nav.book')) ?></a>
                        <a class="btn btn-outline-primary" href="<?= e(maps_link($center['maps_query'])) ?>" target="_blank" rel="noopener">
                            <?= e(t('centers.map')) ?><span class="visually-hidden"> <?= e(t('opens_new_tab')) ?></span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
