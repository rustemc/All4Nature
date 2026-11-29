<?php
// Etkinlik türü ekleme (/admin/event-types/new), düzenleme ve silme (/admin/event-types/{id}).
// Yalnızca site yöneticisi (admin). Ad çok dilli: İngilizce zorunlu, diğer diller isteğe bağlı.
// Bir türü kullanan etkinlik varsa tür silinmez; onun yerine "Active" işareti kaldırılır.

$me     = require_admin();                     // Güvenlik: editörler türleri değiştiremez (403)
$active = 'event_types';
$id     = $params['id'] ?? null;               // adresten gelen tür numarası (yeni kayıtta yok)
$is_new = $id === null;

$type = ['is_active' => 1, 'sort_order' => 0];
$translations = [];
if (!$is_new) {
    $stmt = db()->prepare('SELECT id, is_active, sort_order FROM event_types WHERE id = ?');
    $stmt->execute([$id]);
    $type = $stmt->fetch();
    if (!$type) {
        render_admin('not_found');
        exit;
    }
    $stmt = db()->prepare('SELECT lang, name FROM event_type_translations WHERE event_type_id = ?');
    $stmt->execute([$id]);
    $translations = translations_by_lang($stmt->fetchAll());
}

// Bu türü kullanan etkinlik sayısı (silme kontrolü için)
function event_type_usage(int $type_id): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM events WHERE event_type_id = ?');
    $stmt->execute([$type_id]);
    return (int) $stmt->fetchColumn();
}

$errors = [];

if (is_post()) {
    csrf_check();                              // Güvenlik: başka siteden gönderilen formları reddet

    // --- Silme ---
    if (!$is_new && post_str('action') === 'delete') {
        $used = event_type_usage((int) $id);
        if ($used > 0) {
            flash('danger', at('types.in_use', ['n' => $used]));
            redirect('admin/event-types/' . (int) $id);
        }
        // Çeviriler ON DELETE CASCADE ile kendiliğinden silinir
        db()->prepare('DELETE FROM event_types WHERE id = ?')->execute([$id]);
        flash('success', at('types.deleted'));
        redirect('admin/event-types');
    }

    // --- Kaydetme: formdan gelen değerler ---
    $type['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    $sort_raw = post_str('sort_order');
    $type['sort_order'] = $sort_raw;
    [$translations, $tr_errors] = post_translations(['name' => 150], ['name']);
    $errors = $tr_errors;

    // --- Sunucu tarafı doğrulama ---
    $sort = $sort_raw === '' ? 0 : post_int('sort_order');
    if ($sort === null || $sort > 9999) {
        $errors['sort_order'] = at('types.err_sort');
    }

    if (!$errors) {
        // Tür ve çevirileri birlikte kaydedilir: biri başarısız olursa hiçbiri kaydedilmez
        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($is_new) {
                $stmt = $pdo->prepare('INSERT INTO event_types (is_active, sort_order) VALUES (?, ?)');
                $stmt->execute([$type['is_active'], $sort]);
                $id = (int) $pdo->lastInsertId();
            } else {
                $stmt = $pdo->prepare('UPDATE event_types SET is_active = ?, sort_order = ? WHERE id = ?');
                $stmt->execute([$type['is_active'], $sort, $id]);
            }
            // Eski çeviriler silinir, yalnızca doldurulan diller yeniden yazılır
            $pdo->prepare('DELETE FROM event_type_translations WHERE event_type_id = ?')->execute([$id]);
            $insert = $pdo->prepare('INSERT INTO event_type_translations (event_type_id, lang, name) VALUES (?, ?, ?)');
            foreach ($translations as $lang => $row) {
                $insert->execute([$id, $lang, $row['name']]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;                          // hata log'a yazılır, kullanıcı genel hata sayfası görür
        }
        flash('success', $is_new ? at('types.created') : at('types.updated'));
        redirect('admin/event-types');
    }
}

$title = $is_new ? at('types.new') : at('types.edit');
require __DIR__ . '/templates/top.php';
?>
<p><a class="admin-back" href="<?= e(url('admin/event-types')) ?>"><?= admin_icon('back') ?><?= e(at('types.title')) ?></a></p>
<h1 class="h3 mb-3"><?= e($title) ?></h1>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert"><?= e(at('common.fix_errors')) ?></div>
<?php endif; ?>

<form method="post" class="admin-form" novalidate
      action="<?= e(url($is_new ? 'admin/event-types/new' : 'admin/event-types/' . (int) $id)) ?>">
    <?= csrf_field() ?>
    <?= required_legend() ?>

    <?php
    $lang_fields = [
        ['name' => 'name', 'label' => at('types.name'), 'type' => 'text', 'max' => 150, 'required' => true],
    ];
    require __DIR__ . '/templates/lang_tabs.php';
    ?>

    <div class="mb-3">
        <label class="form-label" for="sort_order"><?= e(at('types.sort_order')) ?></label>
        <input class="form-control admin-input-short<?= invalid_class($errors, 'sort_order') ?>" id="sort_order"
               name="sort_order" value="<?= e($type['sort_order']) ?>" inputmode="numeric" maxlength="4"
               aria-describedby="sort-help">
        <div class="form-text" id="sort-help"><?= e(at('types.sort_help')) ?></div>
        <?= field_error($errors, 'sort_order') ?>
    </div>

    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"<?= $type['is_active'] ? ' checked' : '' ?>>
        <label class="form-check-label" for="is_active"><?= e(at('types.active')) ?></label>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-accent"><?= e(at('common.save')) ?></button>
        <a class="btn btn-outline-secondary" href="<?= e(url('admin/event-types')) ?>"><?= e(at('common.cancel')) ?></a>
    </div>
</form>

<?php if (!$is_new): ?>
    <!-- Silme ayrı ve küçük bir form: POST + CSRF; tarayıcı önce onay sorar (admin.js) -->
    <form method="post" class="admin-form admin-danger-zone mt-4"
          action="<?= e(url('admin/event-types/' . (int) $id)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <h2 class="h6"><?= e(at('types.delete_title')) ?></h2>
        <p class="form-text"><?= e(at('types.delete_help')) ?></p>
        <button type="submit" class="btn btn-outline-danger btn-sm"
                data-confirm="<?= e(at('common.confirm_delete')) ?>"><?= e(at('common.delete')) ?></button>
    </form>
<?php endif; ?>
<?php require __DIR__ . '/templates/bottom.php';
