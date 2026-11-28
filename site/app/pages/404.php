<?php
// Sayfa bulunamadı (404). Router veya bir sayfa not_found() çağırınca açılır.

$page_title = t('notfound.title');
$active_nav = '';

require APP_DIR . '/templates/header.php';
?>
<section class="section">
    <div class="container narrow text-center py-5">
        <p class="display-4 fw-bold text-primary-dark">404</p>
        <h1 class="h3"><?= e(t('notfound.title')) ?></h1>
        <p><?= e(t('notfound.text')) ?></p>
        <a class="btn btn-accent" href="<?= e(url('')) ?>"><?= e(t('notfound.back')) ?></a>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
