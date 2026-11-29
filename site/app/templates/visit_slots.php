<?php
// Ziyaret formundaki saat seçimi (radyo düğmeleri). $choices: visit_slot_choices() çıktısı,
// $slot_id: seçili saat, $errors: form hataları. JS açıkken aynı kutu, tarih değişince
// public/assets/js/booking.js tarafından aynı düzende yeniden çizilir.
?>
<fieldset class="slot-picker" id="f-slot_id" tabindex="-1"
          <?= isset($errors['slot_id']) ? 'aria-describedby="slot_id-error"' : '' ?>>
    <legend class="form-label"><?= e(t('book.f_slot')) ?> <span class="req" aria-hidden="true">*</span></legend>
    <div data-slot-area aria-live="polite">
        <?php if ($choices['days'] !== ''): ?>
            <p class="slot-days"><?= e($choices['days']) ?></p>
        <?php endif; ?>
        <?php if ($choices['message'] !== ''): ?>
            <p class="slot-message"><?= e($choices['message']) ?></p>
        <?php endif; ?>
        <?php if ($choices['slots']): ?>
            <div class="slot-list">
                <?php foreach ($choices['slots'] as $slot): ?>
                    <div class="slot-option">
                        <input class="btn-check" type="radio" name="slot_id" id="slot-<?= (int) $slot['id'] ?>"
                               value="<?= (int) $slot['id'] ?>" <?= $slot['disabled'] ? 'disabled' : '' ?>
                               <?= $slot_id === $slot['id'] && !$slot['disabled'] ? 'checked' : '' ?>>
                        <label class="slot-label" for="slot-<?= (int) $slot['id'] ?>">
                            <span class="slot-time"><?= e($slot['label']) ?></span>
                            <span class="slot-seats"><?= e($slot['text']) ?></span>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <?= field_error($errors, 'slot_id') ?>
</fieldset>
