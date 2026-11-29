<?php
// Materyal (Resources) listesi: /admin/resources. Admin tüm materyalleri görür;
// merkez editörü YALNIZCA kendi merkezinin materyallerini görür (genel proje
// materyallerini düzenleyemez, bu yüzden listede de görmez).
// "Status" sütunu düzenleme sayfasındaki kuralın aynısıdır: yayında + en az bir dosya +
// merkez aktif (veya genel proje materyali) ise "Published", yoksa nedenine göre rozet.

$me     = require_login();
$scope  = user_center_scope();            // null = admin (hepsi), sayı = editörün merkezi
$title  = at('resources.title');
$active = 'resources';

// Güvenlik (merkez kapsamı): "? IS NULL" admin için koşulu kapatır; editörde
// yalnızca kendi merkezinin kayıtları gelir. Bu kontrol sunucuda, her sorguda yapılır.
$stmt = db()->prepare(
    "SELECT r.id, r.resource_type, r.age_group, r.center_id, r.is_published,
            rt.title, ct.name AS center_name, c.is_active AS center_active
       FROM resources r
       JOIN resource_translations rt ON rt.resource_id = r.id AND rt.lang = 'en'
  LEFT JOIN centers c ON c.id = r.center_id
  LEFT JOIN center_translations ct ON ct.center_id = r.center_id AND ct.lang = 'en'
      WHERE (? IS NULL OR r.center_id = ?)
   ORDER BY r.created_at DESC, r.id DESC"
);
$stmt->execute([$scope, $scope]);
$resources = $stmt->fetchAll();

// Dosya dilleri: aynı kapsamla tek sorgu, materyal numarasına göre gruplanır
$stmt = db()->prepare(
    'SELECT f.resource_id, f.lang
       FROM resource_files f
       JOIN resources r ON r.id = f.resource_id
      WHERE (? IS NULL OR r.center_id = ?)'
);
$stmt->execute([$scope, $scope]);
$file_langs = [];
foreach ($stmt->fetchAll() as $row) {
    $file_langs[(int) $row['resource_id']][] = $row['lang'];
}

require __DIR__ . '/templates/top.php';
?>
<div class="admin-page-head">
    <h1 class="h3 mb-0"><?= e(at('resources.title')) ?></h1>
    <a class="btn btn-accent btn-sm admin-btn-icon" href="<?= e(url('admin/resources/new')) ?>"><?= admin_icon('plus') ?><?= e(at('resources.new')) ?></a>
</div>
<p class="text-muted"><?= e(at('resources.intro')) ?></p>

<?php if (!$resources): ?>
    <p class="admin-empty"><?= e(at('resources.none')) ?></p>
<?php else: ?>
    <div class="table-responsive admin-table-wrap">
        <table class="table align-middle admin-table">
            <thead>
            <tr>
                <th scope="col"><?= e(at('resources.col_title')) ?></th>
                <th scope="col"><?= e(at('resources.type')) ?></th>
                <th scope="col" class="admin-col-center"><?= e(at('resources.center')) ?></th>
                <th scope="col"><?= e(at('resources.files')) ?></th>
                <th scope="col"><?= e(at('resources.status')) ?></th>
                <th scope="col"><span class="visually-hidden"><?= e(at('common.edit')) ?></span></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($resources as $r):
                $rid   = (int) $r['id'];
                $langs = $file_langs[$rid] ?? [];
                // Sitede görünüyor mu? (resource_form.php'deki $visible ile aynı kural)
                $center_ok = $r['center_id'] === null || (int) $r['center_active'] === 1;
            ?>
                <tr>
                    <td>
                        <a class="admin-row-link" href="<?= e(url('admin/resources/' . $rid)) ?>"><?= e($r['title']) ?></a>
                        <div class="small text-muted">
                            /r/<?= $rid ?><?= $r['age_group'] !== null ? ' · ' . e(at('resources.age_group')) . ' ' . e($r['age_group']) : '' ?>
                        </div>
                    </td>
                    <td><?= e(at('resources.type.' . $r['resource_type'])) ?></td>
                    <td class="admin-col-center"><?= e($r['center_id'] === null ? at('resources.project_wide') : ($r['center_name'] ?? '—')) ?></td>
                    <td>
                        <?php if ($langs): ?>
                            <?php foreach ($langs as $l): ?>
                                <span class="badge text-bg-light border" title="<?= e(LANGUAGES[$l] ?? $l) ?>"><?= e(strtoupper($l)) ?></span>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span class="small text-muted"><?= e(at('resources.no_files')) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($r['is_published'] && $langs && $center_ok): ?>
                            <span class="badge text-bg-success"><?= e(at('common.published')) ?></span>
                        <?php elseif ($r['is_published']): ?>
                            <!-- Yayında işaretli ama dosyası yok veya merkezi pasif: sitede görünmez -->
                            <span class="badge text-bg-warning"><?= e(at('resources.not_on_site')) ?></span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary"><?= e(at('common.draft')) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('admin/resources/' . $rid)) ?>"
                           aria-label="<?= e(at('common.edit') . ' ' . $r['title']) ?>"><?= e(at('common.edit')) ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/templates/bottom.php';
