<?php
// Etkinlik detay sayfası: /events/{id}. Başlık, tür, merkez, tarih/saat/süre,
// kontenjan ve boş yer, başvuru durumu, açıklama ve "How to apply" bölümü.
// Etkinlik yoksa veya merkezi pasifse 404.

$event = get_event((int) ($params['id'] ?? 0));
if ($event === null) {
    not_found();
}

$state      = event_booking_state($event);
$seats_left = event_seats_left($event);

// "How to apply" kutusundaki açıklama, duruma göre
$apply_text = [
    'open'      => t('calendar.apply_open'),
    'full'      => t('calendar.apply_full'),
    'closed'    => t('calendar.apply_closed'),
    'not_yet'   => t('calendar.apply_not_yet', ['date' => format_date((string) $event['booking_from'])]),
    'completed' => t('calendar.apply_completed'),
    'cancelled' => t('calendar.apply_cancelled'),
][$state];

$page_title = $event['title'];
$active_nav = 'calendar';

require APP_DIR . '/templates/header.php';
?>
<section class="page-head">
    <div class="container">
        <a href="<?= e(url('calendar')) ?>" class="back-link"><?= e(t('calendar.back')) ?></a>
        <p class="center-country mt-3"><?= e($event['type_name']) ?></p>
        <h1<?= lang_attr($event['title_lang']) ?>><?= e($event['title']) ?></h1>
        <p class="event-head-meta">
            <span class="state-badge state-<?= e($state) ?>"><?= e(booking_state_label($state, $event)) ?></span>
            <span><?= e(format_date_range($event['start_date'], $event['end_date'])) ?></span>
        </p>
    </div>
</section>

<section class="section">
    <div class="container">
        <!-- g-4 g-lg-5: telefonda daha dar boşluk: g-5 kenardan taşıp yatay kaydırma çıkarıyordu -->
        <div class="row g-4 g-lg-5">
            <div class="col-lg-7">
                <?php if (!empty($event['description'])): ?>
                    <h2 class="h4"><?= e(t('calendar.about_event')) ?></h2>
                    <!-- nl2br: açıklamadaki satır sonlarını korur; e() önce çalıştığı için güvenli -->
                    <p<?= lang_attr($event['description_lang']) ?>><?= nl2br(e($event['description'])) ?></p>
                <?php endif; ?>

                <div class="apply-box state-<?= e($state) ?>">
                    <h2 class="h4"><?= e(t('calendar.how_to_apply')) ?></h2>
                    <?php if ($state === 'open'): ?>
                        <?php // Aşama 4: başvuru formu buraya ?>
                        <p class="apply-placeholder mb-0"><?= e($apply_text) ?></p>
                    <?php else: ?>
                        <p class="mb-2"><?= e($apply_text) ?></p>
                        <a href="<?= e(url('centers/' . $event['center_slug'])) ?>"><?= e(t('calendar.apply_questions')) ?></a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="info-panel">
                    <dl class="center-meta mb-0">
                        <dt><?= e(t('calendar.date')) ?></dt>
                        <dd><?= e(format_date_range($event['start_date'], $event['end_date'])) ?></dd>
                        <?php if (format_time($event['start_time']) !== ''): ?>
                            <dt><?= e(t('calendar.time')) ?></dt>
                            <dd><?= e(format_time($event['start_time'])) ?></dd>
                        <?php endif; ?>
                        <?php if (!empty($event['duration_text'])): ?>
                            <dt><?= e(t('calendar.duration')) ?></dt>
                            <dd><?= e($event['duration_text']) ?></dd>
                        <?php endif; ?>
                        <dt><?= e(t('calendar.center')) ?></dt>
                        <dd>
                            <a href="<?= e(url('centers/' . $event['center_slug'])) ?>"><?= e($event['center_name']) ?></a><br>
                            <span class="text-muted-strong"><?= e(t('country.' . $event['center_country'])) ?></span>
                        </dd>
                        <dt><?= e(t('calendar.type')) ?></dt>
                        <dd><?= e($event['type_name']) ?></dd>
                        <?php if ($seats_left !== null): ?>
                            <dt><?= e(t('calendar.capacity')) ?></dt>
                            <dd><?= e(t('calendar.capacity_value', ['n' => (int) $event['capacity']])) ?></dd>
                            <?php if (!in_array($state, ['completed', 'cancelled'], true)): ?>
                                <dt><?= e(t('calendar.seats_left')) ?></dt>
                                <dd><?= e((string) $seats_left) ?></dd>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if (!empty($event['booking_from']) || !empty($event['booking_until'])): ?>
                            <dt><?= e(t('calendar.applications')) ?></dt>
                            <dd>
                                <?php if (!empty($event['booking_from'])): ?>
                                    <?= e(t('calendar.booking_from', ['date' => format_date($event['booking_from'])])) ?><br>
                                <?php endif; ?>
                                <?php if (!empty($event['booking_until'])): ?>
                                    <?= e(t('calendar.booking_until', ['date' => format_date($event['booking_until'])])) ?>
                                <?php endif; ?>
                            </dd>
                        <?php endif; ?>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
