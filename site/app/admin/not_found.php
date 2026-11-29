<?php
// Panelde bulunamayan sayfa veya kayıt (404). Başka merkezin kaydı istendiğinde de bu
// sayfa gösterilir; böylece o kaydın var olup olmadığı bile belli olmaz.
// Giriş yapılmamışsa menüsüz ($bare) gösterilir.
http_response_code(404);
$title = at('common.not_found_title');
$bare  = current_user() === null;
require __DIR__ . '/templates/top.php';
?>
<h1 class="h3"><?= e(at('common.not_found_title')) ?></h1>
<p><?= e(at('common.not_found')) ?></p>
<p><a class="btn btn-accent btn-sm" href="<?= e(url('admin')) ?>"><?= e(at('nav.dashboard')) ?></a></p>
<?php require __DIR__ . '/templates/bottom.php';
