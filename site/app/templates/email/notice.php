<?php
// Personele "yeni başvuru" bildirimi (İngilizce). KVKK: içinde kişisel veri yok;
// yalnızca başlık, merkez adı ve panel linki. Değişkenler: $heading, $intro, $button, $link, $footer.
require __DIR__ . '/_top.php';
?>
<h1 style="margin:0 0 12px;font-size:21px;color:#26443A;"><?= e($heading) ?></h1>
<p style="margin:0 0 22px;"><?= e($intro) ?></p>
<p style="margin:0 0 22px;">
    <a href="<?= e($link) ?>" style="display:inline-block;background:#26443A;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 22px;border-radius:999px;"><?= e($button) ?></a>
</p>
<p style="margin:0 0 18px;font-size:13px;color:#4F5F59;"><?= e($footer) ?></p>
<?php require __DIR__ . '/_bottom.php';
