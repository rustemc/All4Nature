<?php
// Yetkisi olmayan sayfayı açmaya çalışan kullanıcıya gösterilir (403).
// Örn. merkez editörü kullanıcı listesini açmaya çalışırsa.
http_response_code(403);
$title = at('common.forbidden_title');
require __DIR__ . '/templates/top.php';
?>
<h1 class="h3"><?= e(at('common.forbidden_title')) ?></h1>
<p><?= e(at('common.forbidden')) ?></p>
<?php require __DIR__ . '/templates/bottom.php';
