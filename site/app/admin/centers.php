<?php
// Merkezler listesi (/admin/centers). Admin beş merkezin hepsini görür,
// editör yalnızca kendi merkezini. "Edit" ile merkez bilgileri düzenlenir.

$me     = require_login();
$active = 'centers';
$title  = at('centers.title');

// Güvenlik: editör için liste sunucuda kendi merkeziyle sınırlanır
$scope = user_center_scope();
$stmt  = db()->prepare(
    "SELECT c.id, c.slug, c.country, c.is_active, c.sort_order, ce.name
       FROM centers c
       JOIN center_translations ce ON ce.center_id = c.id AND ce.lang = 'en'
      WHERE (? IS NULL OR c.id = ?)
   ORDER BY c.sort_order, c.id"
);
$stmt->execute([$scope, $scope]);
$rows = $stmt->fetchAll();

require __DIR__ . '/templates/top.php';
?>
<h1 class="h3 mb-2"><?= e(at('centers.title')) ?></h1>
<p class="text-muted mb-3"><?= e(at('centers.intro')) ?></p>

<?php if (!$rows): ?>
    <p class="admin-empty"><?= e(at('centers.none')) ?></p>
<?php else: ?>
    <div class="table-responsive admin-table-wrap">
        <table class="table align-middle admin-table">
            <thead>
            <tr>
                <th scope="col"><?= e(at('centers.name')) ?></th>
                <th scope="col"><?= e(at('centers.country')) ?></th>
                <th scope="col"><?= e(at('centers.status')) ?></th>
                <th scope="col"><span class="visually-hidden"><?= e(at('common.actions')) ?></span></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $c): ?>
                <tr>
                    <td>
                        <a class="admin-row-link" href="<?= e(url('admin/centers/' . (int) $c['id'])) ?>"><?= e($c['name']) ?></a>
                        <div class="small text-muted">/centers/<?= e($c['slug']) ?></div>
                    </td>
                    <td><?= e($c['country']) ?></td>
                    <td>
                        <?php if ($c['is_active']): ?>
                            <span class="badge text-bg-success"><?= e(at('centers.active_badge')) ?></span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary"><?= e(at('centers.inactive_badge')) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('admin/centers/' . (int) $c['id'])) ?>"
                           aria-label="<?= e(at('common.edit') . ' ' . $c['name']) ?>"><?= e(at('common.edit')) ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/templates/bottom.php';
