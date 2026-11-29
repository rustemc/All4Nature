<?php
// Başvurudan sonraki "teşekkürler" sayfası: /booking/thanks. Özet oturumda yalnızca bir kez
// durur (bkz. booking_take_thanks); sayfa yenilenirse yalnızca genel teşekkür metni görünür.
// Kişisel bilgiler sayfa adresinde (URL) yer almaz.

$summary    = booking_take_thanks();
$page_title = t('book.thanks_title');
$active_nav = '';
header('Cache-Control: no-store');                   // geri tuşuyla özet tekrar görünmesin

require APP_DIR . '/templates/header.php';
?>
<section class="page-head">
    <div class="container">
        <h1><?= e(t('book.thanks_title')) ?></h1>
        <p class="lead"><?= e(t('book.thanks_lead')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-7">
                <?php if ($summary !== null): ?>
                    <div class="thanks-ref">
                        <span><?= e(t('book.sum_ref')) ?></span>
                        <strong><?= e($summary['ref']) ?></strong>
                    </div>
                    <dl class="thanks-list">
                        <?php foreach ($summary['rows'] as $i => [$label, $value]): ?>
                            <?php if ($i === 0) { continue; } // numara yukarıda büyük yazıldı ?>
                            <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                    <p><?= e($summary['email'] !== '' ? t('book.thanks_email', ['email' => $summary['email']]) : t('book.thanks_no_email')) ?></p>
                <?php endif; ?>
                <p><?= e(t('book.thanks_next')) ?></p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a class="btn btn-accent" href="<?= e(url('calendar')) ?>"><?= e(t('calendar.see_calendar')) ?></a>
                    <a class="btn btn-ghost" href="<?= e(url('')) ?>"><?= e(t('notfound.back')) ?></a>
                </div>
            </div>
            <?php if ($summary !== null && $summary['contact'] !== ''): ?>
                <div class="col-lg-5">
                    <aside class="info-panel">
                        <h2 class="h6"><?= e(t('mail.confirm_contact')) ?></h2>
                        <!-- nl2br: telefon ve e-posta ayrı satırda; e() önce çalıştığı için güvenli -->
                        <p class="mb-3"><?= nl2br(e($summary['contact'])) ?></p>
                        <a class="link-arrow small" href="<?= e(url('centers/' . $summary['center_slug'])) ?>"><?= e(t('centers.details')) ?></a>
                    </aside>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
