<?php
// Başvurana özetli e-posta (başvuru alındı / onaylandı / iptal edildi), başvurduğu dilde.
// $s: booking_summary() çıktısı. $heading, $intro, $next: e-postanın türüne göre metinler
// (bkz. booking_send_summary_mail). Yalnızca başvuranın kendi girdiği bilgiler + merkezin
// kurumsal iletişim bilgisi.
require __DIR__ . '/_top.php';
?>
<h1 style="margin:0 0 12px;font-size:21px;color:#26443A;"><?= e($heading) ?></h1>
<p style="margin:0 0 18px;"><?= e($intro) ?></p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;background:#EEF3F0;border-radius:10px;">
    <?php foreach ($s['rows'] as [$label, $value]): ?>
        <tr>
            <td style="padding:8px 14px;font-size:13px;color:#4F5F59;vertical-align:top;width:38%;"><?= e($label) ?></td>
            <td style="padding:8px 14px;font-size:15px;font-weight:bold;vertical-align:top;"><?= e($value) ?></td>
        </tr>
    <?php endforeach; ?>
</table>
<p style="margin:0 0 18px;"><?= e($next) ?></p>
<?php if ($s['contact'] !== ''): ?>
    <p style="margin:0 0 6px;font-weight:bold;"><?= e(t('mail.confirm_contact')) ?></p>
    <!-- nl2br: telefon ve e-posta ayrı satırda; e() önce çalıştığı için güvenli -->
    <p style="margin:0 0 18px;"><?= nl2br(e($s['contact'])) ?></p>
<?php endif; ?>
<p style="margin:0 0 18px;font-size:13px;color:#4F5F59;">
    <?= e(t('mail.confirm_footer')) ?>
    <a href="<?= e(absolute_url('')) ?>" style="color:#26489A;"><?= e(preg_replace('#^https?://#', '', rtrim(absolute_url(''), '/'))) ?></a>
</p>
<?php require __DIR__ . '/_bottom.php';
