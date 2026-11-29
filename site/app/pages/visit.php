<?php
// Merkez ziyaret randevusu: /visit (ör. /visit?center=mtirala). Ziyaretçi merkez, tarih ve
// saat seçer, bilgilerini yazar. Saatler o günün boş kontenjanıyla gösterilir.
// JS açıksa saatler tarih seçilince anında gelir (visit/slots); kapalıysa "Show available
// times" düğmesi aynı sayfayı seçilen tarihle yeniden açar (yazılanlar kaybolmaz).

$centers = get_centers();
$values  = booking_empty_values();
$values['participants'] = '1';
$errors     = [];
$form_error = '';

// Seçili merkez: formdan (POST) veya adresten (?center=slug). Yalnızca aktif merkezler geçerli.
$center_slug = is_post() ? post_str('center') : (is_string($_GET['center'] ?? null) ? $_GET['center'] : '');
$center = null;
foreach ($centers as $c) {
    if ($c['slug'] === $center_slug) {
        $center = $c;
    }
}
$date    = is_post() ? post_str('visit_date') : '';
$slot_id = is_post() ? post_int('slot_id') : null;

if (is_post()) {
    csrf_check();                                    // Güvenlik: başka siteden gönderilen formu reddet
    $only_slots = ($_POST['action'] ?? '') === 'slots';
    if (!$only_slots && !booking_spam_check_passed()) {
        app_log('INFO', 'Booking honeypot triggered (visit)');
        redirect('booking/thanks');
    }
    [$values, $errors] = booking_read_form();
    if ($only_slots) {
        $errors = [];                                // yalnızca saatleri göster; henüz doğrulama yok
    } else {
        // Sunucu tarafı kontroller (tarayıcıdaki min/max'a güvenilmez)
        if ($center === null) {
            $errors = ['center' => t('book.err_center')] + $errors;
        }
        if (!valid_date($date) || $date < visit_date_min() || $date > visit_date_max()) {
            $errors = ['visit_date' => t('book.err_date_range', ['min' => format_date(visit_date_min()), 'max' => format_date(visit_date_max())])] + $errors;
        } elseif ($slot_id === null) {
            $errors = ['slot_id' => t('book.err_slot')] + $errors;
        }
        if (booking_rate_limited()) {
            $form_error = t('book.err_rate');
        } elseif (!$errors) {
            // Kontenjan kilit altında yeniden kontrol edilir (bkz. booking_create_visit)
            $result = booking_create_visit((int) $center['id'], $date, $slot_id, $values);
            if (isset($result['id'])) {
                $label = '';
                foreach (visit_slots_for_date((int) $center['id'], $date) as $s) {
                    if ($s['id'] === $slot_id) {
                        $label = $s['label'];
                    }
                }
                $summary = booking_summary($result['id'], t('book.visit_what'), $center,
                    format_date($date) . ($label !== '' ? ', ' . $label : ''), $values);
                booking_after_save($result['id'], (int) $center['id'], 'visit', $summary);
                redirect('booking/thanks');
            }
            if ($result['error'] === 'too_many') {
                $errors['participants'] = t('book.err_too_many', ['n' => $result['seats_left']]);
            } elseif ($result['error'] === 'full') {
                $errors['slot_id'] = t('book.err_slot_full');
            } else {
                $errors['slot_id'] = t('book.err_slot');
            }
        }
    }
}

$choices    = visit_slot_choices($center, $date);
$page_title = t('book.visit_title');
$active_nav = 'visit';
$page_scripts = ['js/booking.js'];

require APP_DIR . '/templates/header.php';
?>
<section class="page-head">
    <div class="container">
        <h1><?= e(t('book.visit_title')) ?></h1>
        <p class="lead"><?= e(t('book.visit_intro')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-8">
                <form method="post" action="<?= e(url('visit')) ?>" class="book-form" novalidate data-live-messages="<?= booking_live_messages() ?>"
                      data-visit-form data-slots-url="<?= e(url('visit/slots')) ?>">
                    <?= csrf_field() ?>
                    <!-- Bir alanda Enter'a basılınca formun İLK gönder düğmesi çalışır. Bu gizli kopya
                         sayesinde Enter "saatleri göster" değil "gönder" anlamına gelir. -->
                    <button type="submit" class="visually-hidden" tabindex="-1" aria-hidden="true"></button>
                    <p class="small text-muted-strong mb-3"><span class="req" aria-hidden="true">*</span> <?= e(t('book.required_legend')) ?></p>
                    <?php require APP_DIR . '/templates/booking_errors.php'; ?>

                    <fieldset class="book-section">
                        <legend class="book-legend"><?= e(t('book.section_visit')) ?></legend>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="f-center"><?= e(t('book.f_center')) ?> <span class="req" aria-hidden="true">*</span></label>
                                <select class="form-select<?= invalid_class($errors, 'center') ?>" id="f-center" name="center" required data-live="center"
                                        <?= isset($errors['center']) ? 'aria-invalid="true" aria-describedby="center-error"' : '' ?>>
                                    <option value=""><?= e(t('book.choose_center')) ?></option>
                                    <?php foreach ($centers as $c): ?>
                                        <option value="<?= e($c['slug']) ?>" <?= $center !== null && $center['slug'] === $c['slug'] ? 'selected' : '' ?>>
                                            <?= e($c['name']) ?> (<?= e(t('country.' . $c['country'])) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?= field_error($errors, 'center') ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="f-visit_date"><?= e(t('book.f_date')) ?> <span class="req" aria-hidden="true">*</span></label>
                                <input type="date" class="form-control<?= invalid_class($errors, 'visit_date') ?>" id="f-visit_date" name="visit_date" data-live="date"
                                       value="<?= e(valid_date($date) ? $date : '') ?>" min="<?= e(visit_date_min()) ?>" max="<?= e(visit_date_max()) ?>" required
                                       aria-describedby="f-visit_date-help<?= isset($errors['visit_date']) ? ' visit_date-error' : '' ?>"
                                       <?= isset($errors['visit_date']) ? 'aria-invalid="true"' : '' ?>>
                                <div class="form-text" id="f-visit_date-help"><?= e(t('book.f_date_help')) ?></div>
                                <?= field_error($errors, 'visit_date') ?>
                            </div>
                            <div class="col-12">
                                <?php require APP_DIR . '/templates/visit_slots.php'; ?>
                                <!-- JS kapalıyken saatleri getiren düğme; JS açıksa gizlenir (saatler kendiliğinden gelir) -->
                                <button type="submit" name="action" value="slots" class="btn btn-ghost btn-sm mt-2" data-slots-button formnovalidate>
                                    <?= e(t('book.show_slots')) ?>
                                </button>
                            </div>
                        </div>
                    </fieldset>

                    <?php require APP_DIR . '/templates/booking_fields.php'; ?>
                    <button type="submit" class="btn btn-accent btn-lg"><?= e(t('book.submit_visit')) ?></button>
                </form>
            </div>
            <div class="col-lg-4">
                <aside class="info-panel book-aside">
                    <h2 class="h6"><?= e(t('book.visit_aside_title')) ?></h2>
                    <p class="small mb-3"><?= e(t('book.visit_aside_text')) ?></p>
                    <a class="link-arrow small" href="<?= e(url('calendar')) ?>"><?= e(t('book.visit_aside_link')) ?></a>
                </aside>
            </div>
        </div>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
