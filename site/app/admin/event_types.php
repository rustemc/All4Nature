<?php
// Etkinlik türleri listesi (/admin/event-types). Yalnızca site yöneticisi (admin) görür.
// Türler etkinlik formunda ve ziyaretçi takviminin filtresinde kullanılır.
// Ekleme/düzenleme/silme event_type_form.php dosyasındadır.

require_admin();                               // Güvenlik: editörler türleri değiştiremez (403)
$title  = at('types.title');
$active = 'event_types';

// Her tür: İngilizce adı, durumu, sırası ve kaç etkinlikte kullanıldığı
// (kullanılan tür silinemez; sayıyı görmek bunu anlamayı kolaylaştırır)
$types = db()->query(
    "SELECT t.id, t.is_active, t.sort_order, tt.name,
            (SELECT COUNT(*) FROM events ev WHERE ev.event_type_id = t.id) AS events_count
       FROM event_types t
       JOIN event_type_translations tt ON tt.event_type_id = t.id AND tt.lang = 'en'
      ORDER BY t.sort_order, t.id"
)->fetchAll();

require __DIR__ . '/templates/top.php';
?>
<div class="admin-page-head">
    <h1 class="h3 mb-0"><?= e(at('types.title')) ?></h1>
    <a class="btn btn-accent btn-sm admin-btn-icon" href="<?= e(url('admin/event-types/new')) ?>"><?= admin_icon('plus') ?><?= e(at('types.new')) ?></a>
</div>
<p class="text-muted"><?= e(at('types.intro')) ?></p>

<?php if (!$types): ?>
    <p class="admin-empty"><?= e(at('types.none')) ?></p>
<?php else: ?>
    <div class="table-responsive admin-table-wrap">
        <table class="table align-middle admin-table">
            <thead>
            <tr>
                <th scope="col"><?= e(at('types.name')) ?></th>
                <th scope="col"><?= e(at('types.status')) ?></th>
                <th scope="col"><?= e(at('types.sort_order')) ?></th>
                <th scope="col"><?= e(at('types.events_count')) ?></th>
                <th scope="col"><span class="visually-hidden"><?= e(at('common.edit')) ?></span></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($types as $type): ?>
                <tr>
                    <td><a class="admin-row-link" href="<?= e(url('admin/event-types/' . (int) $type['id'])) ?>"><?= e($type['name']) ?></a></td>
                    <td>
                        <?php if ($type['is_active']): ?>
                            <span class="badge text-bg-success"><?= e(at('users.status_active')) ?></span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary"><?= e(at('users.status_inactive')) ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= (int) $type['sort_order'] ?></td>
                    <td><?= (int) $type['events_count'] ?></td>
                    <td class="text-end">
                        <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('admin/event-types/' . (int) $type['id'])) ?>"
                           aria-label="<?= e(at('common.edit') . ' ' . $type['name']) ?>"><?= e(at('common.edit')) ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/templates/bottom.php';
