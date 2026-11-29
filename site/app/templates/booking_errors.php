<?php
// Formun üstündeki hata kutusu. $form_error: genel hata (ör. kontenjan doldu);
// $errors: alan hataları. Her alan hatası o alana giden bir link (klavye/ekran okuyucu
// kullanıcıları hatalı alana doğrudan gidebilsin). tabindex="-1" + JS ile odak buraya gelir.
if ($form_error === '' && !$errors) {
    return;
}
?>
<div class="alert alert-danger book-alert" role="alert" tabindex="-1" id="form-errors">
    <?php if ($form_error !== ''): ?>
        <p class="mb-0 fw-semibold"><?= e($form_error) ?></p>
    <?php endif; ?>
    <?php if ($errors): ?>
        <p class="fw-semibold mb-1"><?= e(t('book.err_summary')) ?></p>
        <ul class="mb-0">
            <?php foreach ($errors as $field => $message): ?>
                <li><a href="#f-<?= e($field) ?>"><?= e($message) ?></a></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
