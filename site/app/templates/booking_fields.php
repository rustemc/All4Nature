<?php
// Etkinlik başvurusu ve ziyaret randevusu formlarının ORTAK alanları: başvuranın bilgileri,
// grup bilgisi, onay kutuları (yetişkin/kurum + kişisel veri rızası) ve spam tuzağı.
// Çağıran sayfa $values ve $errors değişkenlerini hazırlar (bkz. lib/booking.php).
// KVKK (en az veri): yalnızca docs/kvkk.md'deki alanlar; dosya yükleme yok.
?>
<fieldset class="book-section">
    <legend class="book-legend"><?= e(t('book.section_you')) ?></legend>
    <div class="row g-3">
        <div class="col-12">
            <?= booking_field('applicant_name', t('book.f_name'), $values, $errors, 'text', true,
                'maxlength="190" autocomplete="name" data-live="name"', t('book.f_name_help')) ?>
        </div>
        <div class="col-md-6">
            <?= booking_field('phone', t('book.f_phone'), $values, $errors, 'tel', true,
                'maxlength="40" autocomplete="tel" inputmode="tel" data-live="phone"') ?>
        </div>
        <div class="col-md-6">
            <?= booking_field('email', t('book.f_email'), $values, $errors, 'email', false,
                'maxlength="190" autocomplete="email" data-live="email"', t('book.f_email_help')) ?>
        </div>
        <div class="col-md-6">
            <?= booking_field('country', t('book.f_country'), $values, $errors, 'text', true,
                'maxlength="80" autocomplete="country-name" list="country-list" data-live="text"') ?>
            <!-- Öneri listesi: ortak ülkeler; başka ülke de yazılabilir -->
            <datalist id="country-list">
                <?php foreach (['TR', 'BG', 'GE', 'MD', 'RO'] as $code): ?>
                    <option value="<?= e(t('country.' . $code)) ?>"></option>
                <?php endforeach; ?>
            </datalist>
        </div>
        <div class="col-md-6">
            <?= booking_field('city', t('book.f_city'), $values, $errors, 'text', true,
                'maxlength="80" autocomplete="address-level2" data-live="text"') ?>
        </div>
    </div>
</fieldset>

<fieldset class="book-section">
    <legend class="book-legend"><?= e(t('book.section_group')) ?></legend>
    <div class="row g-3">
        <div class="col-sm-6 col-md-4">
            <?= booking_field('participants', t('book.f_participants'), $values, $errors, 'number', true,
                'min="1" max="' . BOOKING_MAX_PARTICIPANTS . '" step="1" inputmode="numeric" data-live="participants"', t('book.f_participants_help')) ?>
        </div>
        <div class="col-12">
            <?= booking_field('notes', t('book.f_notes'), $values, $errors, 'textarea', false,
                'maxlength="' . BOOKING_NOTES_MAX . '"', t('book.f_notes_help')) ?>
        </div>
    </div>
</fieldset>

<fieldset class="book-section">
    <legend class="book-legend"><?= e(t('book.section_consent')) ?></legend>

    <div class="form-check book-check">
        <input class="form-check-input<?= invalid_class($errors, 'adult_confirmed') ?>" type="checkbox"
               id="f-adult_confirmed" name="adult_confirmed" value="1" required data-live="checkbox"
               <?= $values['adult_confirmed'] ? 'checked' : '' ?>
               <?= isset($errors['adult_confirmed']) ? 'aria-invalid="true" aria-describedby="adult_confirmed-error"' : '' ?>>
        <label class="form-check-label" for="f-adult_confirmed">
            <?= e(t('book.f_adult')) ?> <span class="req" aria-hidden="true">*</span>
        </label>
        <?= field_error($errors, 'adult_confirmed') ?>
    </div>

    <!-- Programın resmî kişisel veri / rıza metni (docs/kvkk.md). Uzun olduğu için kaydırılabilir kutuda;
         tabindex="0": klavyeyle de kaydırılabilsin -->
    <div class="consent-text" id="consent-text" tabindex="0" role="region" aria-label="<?= e(t('book.consent_label')) ?>">
        <?php foreach (explode("\n", t('book.consent_programme')) as $para): ?>
            <p><?= e($para) ?></p>
        <?php endforeach; ?>
    </div>

    <!-- Güvenlik/KVKK: onay kutusu önceden işaretli DEĞİL; ziyaretçi kendisi işaretler.
         Onay zamanı veritabanına kaydedilir (bookings.consent_at). -->
    <div class="form-check book-check">
        <input class="form-check-input<?= invalid_class($errors, 'consent') ?>" type="checkbox"
               id="f-consent" name="consent" value="1" required data-live="checkbox"
               <?= $values['consent'] ? 'checked' : '' ?>
               aria-describedby="consent-text<?= isset($errors['consent']) ? ' consent-error' : '' ?>"
               <?= isset($errors['consent']) ? 'aria-invalid="true"' : '' ?>>
        <label class="form-check-label" for="f-consent">
            <?= e(t('book.f_consent')) ?>
            <a href="<?= e(url('privacy')) ?>" target="_blank" rel="noopener"><?= e(t('book.privacy_link')) ?><span class="visually-hidden"> <?= e(t('opens_new_tab')) ?></span></a>
            <span class="req" aria-hidden="true">*</span>
        </label>
        <?= field_error($errors, 'consent') ?>
    </div>
</fieldset>

<!-- Spam tuzağı (honeypot): insanlar bu alanı görmez; otomatik formlar doldurur.
     Doluysa başvuru kaydedilmez. Ekran okuyuculardan ve klavyeden de gizli. -->
<div class="hp-field" aria-hidden="true">
    <label for="f-website">Website</label>
    <input type="text" id="f-website" name="website" value="" tabindex="-1" autocomplete="off">
</div>
