<?php
// Panelin ilk sayfası (pano). Giriş yapan kullanıcıyı karşılar.
// Sonraki aşamalarda burada yeni başvurular gibi özetler görünecek.
$me     = require_login();
$title  = at('dashboard.title');
$active = 'dashboard';
require __DIR__ . '/templates/top.php';
?>
<h1 class="h3 mb-3"><?= e(at('dashboard.title')) ?></h1>
<p class="lead"><?= e(at('dashboard.welcome', ['name' => $me['username']])) ?></p>
<ul class="list-unstyled">
    <li><?= e(at('dashboard.role', ['role' => at('role.' . $me['role'])])) ?></li>
    <?php if ($me['role'] === 'editor'): ?>
        <li><?= e(at('dashboard.center', ['center' => $me['center_name'] ?? '—'])) ?></li>
    <?php endif; ?>
</ul>
<p class="text-muted"><?= e(at('dashboard.next')) ?></p>
<?php require __DIR__ . '/templates/bottom.php';
