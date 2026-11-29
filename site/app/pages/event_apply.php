<?php
// Etkinlik başvuru formu: /events/{id}/apply. Formu gösterir; gönderilince doğrular,
// kontenjanı kontrol edip kaydeder, e-postaları gönderir ve "teşekkürler" sayfasına yollar.
// Başvuru açık değilse form gösterilmez (durum açıklaması + etkinlik sayfasına link).

$event = get_event((int) ($params['id'] ?? 0));
if ($event === null) {
    not_found();
}

$state      = event_booking_state($event);
$values     = booking_empty_values();
$values['participants'] = '1';
$errors     = [];
$form_error = '';

if (is_post() && $state === 'open') {
    csrf_check();                                    // Güvenlik: başka siteden gönderilen formu reddet
    if (!booking_spam_check_passed()) {
        // Spam tuzağı doldurulmuş: kaydetmeden, hiçbir şey belli etmeden teşekkür sayfasına gönder
        app_log('INFO', 'Booking honeypot triggered (event ' . (int) $event['id'] . ')');
        redirect('booking/thanks');
    }
    [$values, $errors] = booking_read_form();
    if (booking_rate_limited()) {
        $form_error = t('book.err_rate');
    } elseif (!$errors) {
        // Kontenjan kaydın yazıldığı anda kilit altında yeniden kontrol edilir (bkz. booking_create_event)
        $result = booking_create_event($event, $values);
        if (isset($result['id'])) {
            $when = format_date_range($event['start_date'], $event['end_date'])
                . (format_time($event['start_time']) !== '' ? ', ' . format_time($event['start_time']) : '');
            $center  = get_center_by_id((int) $event['center_id']);
            $summary = booking_summary($result['id'], $event['title'], $center, $when, $values);
            booking_after_save($result['id'], (int) $event['center_id'], 'event', $summary);
            redirect('booking/thanks');
        }
        if ($result['error'] === 'too_many') {
            $errors['participants'] = t('book.err_too_many', ['n' => $result['seats_left']]);
        } else {
            $form_error = t($result['error'] === 'full' ? 'book.err_full' : 'book.err_closed');
            $state = event_booking_state(get_event((int) $event['id']) ?? $event);
        }
    }
}

$seats_left = event_seats_left($event);
$page_title = t('book.event_title') . ': ' . $event['title'];
$active_nav = 'calendar';
$page_scripts = ['js/booking.js'];

require APP_DIR . '/templates/header.php';
?>
<section class="page-head">
    <div class="container">
        <a href="<?= e(url('events/' . (int) $event['id'])) ?>" class="back-link"><?= e(t('book.back_event')) ?></a>
        <p class="center-country mt-3"><?= e(t('book.event_title')) ?></p>
        <h1<?= lang_attr($event['title_lang']) ?>><?= e($event['title']) ?></h1>
        <p class="lead"><?= e(format_date_range($event['start_date'], $event['end_date'])) ?> · <?= e($event['center_name']) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-8">
                <?php if ($state !== 'open'): ?>
                    <?php require APP_DIR . '/templates/booking_errors.php'; ?>
                    <div class="apply-box mt-0">
                        <p class="mb-2"><?= e(booking_state_text($state, $event)) ?></p>
                        <a href="<?= e(url('events/' . (int) $event['id'])) ?>"><?= e(t('book.back_event')) ?></a>
                    </div>
                <?php else: ?>
                    <form method="post" action="<?= e(url('events/' . (int) $event['id'] . '/apply')) ?>" class="book-form" novalidate data-live-messages="<?= booking_live_messages() ?>">
                        <?= csrf_field() ?>
                        <p class="small text-muted-strong mb-3"><span class="req" aria-hidden="true">*</span> <?= e(t('book.required_legend')) ?></p>
                        <?php require APP_DIR . '/templates/booking_errors.php'; ?>
                        <?php require APP_DIR . '/templates/booking_fields.php'; ?>
                        <button type="submit" class="btn btn-accent btn-lg"><?= e(t('book.submit_event')) ?></button>
                    </form>
                <?php endif; ?>
            </div>
            <div class="col-lg-4">
                <aside class="info-panel book-aside" aria-label="<?= e(t('book.event_summary')) ?>">
                    <dl class="center-meta mb-0">
                        <dt><?= e(t('calendar.date')) ?></dt>
                        <dd><?= e(format_date_range($event['start_date'], $event['end_date'])) ?></dd>
                        <?php if (format_time($event['start_time']) !== ''): ?>
                            <dt><?= e(t('calendar.time')) ?></dt>
                            <dd><?= e(format_time($event['start_time'])) ?></dd>
                        <?php endif; ?>
                        <dt><?= e(t('calendar.center')) ?></dt>
                        <dd><?= e($event['center_name']) ?></dd>
                        <dt><?= e(t('calendar.type')) ?></dt>
                        <dd><?= e($event['type_name']) ?></dd>
                        <?php if ($seats_left !== null): ?>
                            <dt><?= e(t('calendar.seats_left')) ?></dt>
                            <dd class="mb-0"><?= e((string) $seats_left) ?></dd>
                        <?php endif; ?>
                    </dl>
                </aside>
            </div>
        </div>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
