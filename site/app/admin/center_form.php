<?php
// Merkez bilgilerini düzenleme (/admin/centers/{id}): ad ve açıklama (çok dilli),
// adres, Google Maps arama metni, telefon, e-posta, konaklama kapasitesi.
// Adres kısaltması (slug) ve ülke DEĞİŞTİRİLEMEZ: basılı materyallerdeki ve QR
// kodlardaki adresler 10 yıl aynı kalmalı. Aktiflik ve sıra yalnızca admin içindir.

$me       = require_login();
$active   = 'centers';
$is_admin = is_admin();
$id       = (int) ($params['id'] ?? 0);

$stmt = db()->prepare(
    'SELECT id, slug, country, partner_name, address, maps_query, phone, email,
            accommodation_capacity, sort_order, is_active
       FROM centers WHERE id = ?'
);
$stmt->execute([$id]);
$center = $stmt->fetch();
// Güvenlik: editör başka merkezi açamaz; "bulunamadı" görünür (var olduğu bile belli olmasın)
if (!$center || !can_access_center((int) $center['id'])) {
    render_admin('not_found');
    exit;
}

// Çok dilli alanlar (lang_tabs.php şablonu için)
$lang_fields = [
    ['name' => 'name',        'label' => at('centers.name'),        'type' => 'text',     'max' => 255,  'required' => true],
    ['name' => 'description', 'label' => at('centers.description'), 'type' => 'textarea', 'max' => 5000, 'required' => false, 'rows' => 8],
];
$stmt = db()->prepare('SELECT lang, name, description FROM center_translations WHERE center_id = ?');
$stmt->execute([$id]);
$translations = translations_by_lang($stmt->fetchAll());

// Formda gösterilecek değerler (metin olarak; sayı alanları da)
$form = [
    'address'                => (string) $center['address'],
    'maps_query'             => (string) $center['maps_query'],
    'phone'                  => (string) $center['phone'],
    'email'                  => (string) $center['email'],
    'accommodation_capacity' => $center['accommodation_capacity'] === null ? '' : (string) $center['accommodation_capacity'],
    'sort_order'             => (string) $center['sort_order'],
    'is_active'              => (int) $center['is_active'],
];
$errors = [];

if (is_post()) {
    csrf_check();

    [$translations, $errors] = post_translations(['name' => 255, 'description' => 5000], ['name']);

    foreach (['address', 'maps_query', 'phone', 'email', 'accommodation_capacity'] as $field) {
        $form[$field] = post_str($field);
    }

    // --- Sunucu tarafı doğrulama ---
    if (mb_strlen($form['address']) > 255) {
        $errors['address'] = at('content.too_long', ['n' => 255]);
    }
    if ($form['maps_query'] === '') {
        $errors['maps_query'] = at('centers.err_maps');
    } elseif (mb_strlen($form['maps_query']) > 255) {
        $errors['maps_query'] = at('content.too_long', ['n' => 255]);
    }
    // Telefon: yalnızca rakam, boşluk ve + ( ) - . / işaretleri
    if ($form['phone'] !== '' && !preg_match('#^[0-9 +().\-/]{3,50}$#', $form['phone'])) {
        $errors['phone'] = at('centers.err_phone');
    }
    if ($form['email'] !== '' && (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || strlen($form['email']) > 190)) {
        $errors['email'] = at('centers.err_email');
    }
    $capacity = null;
    if ($form['accommodation_capacity'] !== '') {
        if (preg_match('/^\d{1,6}$/', $form['accommodation_capacity']) && (int) $form['accommodation_capacity'] <= MAX_CAPACITY) {
            $capacity = (int) $form['accommodation_capacity'];
        } else {
            $errors['accommodation_capacity'] = at('centers.err_capacity', ['max' => MAX_CAPACITY]);
        }
    }

    // Aktiflik ve sıra: yalnızca admin değiştirebilir. Güvenlik: editör bu alanları
    // formda göndermiş olsa bile dikkate alınmaz, mevcut değerler korunur.
    $sort_order = (int) $center['sort_order'];
    $is_active  = (int) $center['is_active'];
    if ($is_admin) {
        $form['sort_order'] = post_str('sort_order');
        $form['is_active']  = isset($_POST['is_active']) ? 1 : 0;
        if (preg_match('/^\d{1,4}$/', $form['sort_order'])) {
            $sort_order = (int) $form['sort_order'];
        } else {
            $errors['sort_order'] = at('centers.err_sort');
        }
        $is_active = $form['is_active'];
    }

    if (!$errors) {
        // Merkez satırı ve çeviriler birlikte kaydedilir: biri başarısız olursa hiçbiri kaydedilmez (transaction)
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'UPDATE centers SET address = ?, maps_query = ?, phone = ?, email = ?,
                        accommodation_capacity = ?, sort_order = ?, is_active = ?
                  WHERE id = ?'
            );
            $stmt->execute([
                $form['address'] !== '' ? $form['address'] : null,
                $form['maps_query'],
                $form['phone'] !== '' ? $form['phone'] : null,
                $form['email'] !== '' ? $form['email'] : null,
                $capacity, $sort_order, $is_active, $id,
            ]);

            // Çeviriler: önce hepsi silinir, sonra yalnızca doldurulan diller eklenir
            // (boş bırakılan dil sitede İngilizceye düşer)
            $pdo->prepare('DELETE FROM center_translations WHERE center_id = ?')->execute([$id]);
            $insert = $pdo->prepare('INSERT INTO center_translations (center_id, lang, name, description) VALUES (?, ?, ?, ?)');
            foreach ($translations as $lang => $row) {
                $insert->execute([$id, $lang, $row['name'], $row['description'] !== '' ? $row['description'] : null]);
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;                // ayrıntı log'a yazılır, kullanıcı genel hata görür
        }
        flash('success', at('centers.updated'));
        redirect('admin/centers');
    }
}

$title = at('centers.edit');
require __DIR__ . '/templates/top.php';
?>
<p><a class="admin-back" href="<?= e(url('admin/centers')) ?>"><?= admin_icon('back') ?><?= e(at('centers.title')) ?></a></p>
<h1 class="h3 mb-3"><?= e($title) ?>: <?= e($translations['en']['name'] ?? '') ?></h1>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert"><?= e(at('common.fix_errors')) ?></div>
<?php endif; ?>

<form method="post" class="admin-form" novalidate action="<?= e(url('admin/centers/' . $id)) ?>">
    <?= csrf_field() ?>
    <?= required_legend() ?>

    <!-- Değiştirilemeyen bilgiler (yalnızca gösterilir, formla gönderilmez) -->
    <dl class="row small mb-3 center-fixed">
        <dt class="col-sm-4"><?= e(at('centers.slug')) ?></dt>
        <dd class="col-sm-8"><code>/centers/<?= e($center['slug']) ?></code>
            <?php if ($center['is_active']): ?>
                &middot; <a href="<?= e(url('centers/' . $center['slug'])) ?>" target="_blank" rel="noopener"><?= e(at('centers.view_public')) ?></a>
            <?php endif; ?>
        </dd>
        <dt class="col-sm-4"><?= e(at('centers.country')) ?></dt>
        <dd class="col-sm-8"><?= e($center['country']) ?></dd>
        <dt class="col-sm-4"><?= e(at('centers.partner')) ?></dt>
        <dd class="col-sm-8"><?= e($center['partner_name']) ?></dd>
    </dl>
    <p class="form-text mb-4"><?= e(at('centers.readonly_help')) ?></p>

    <?php require __DIR__ . '/templates/lang_tabs.php'; ?>

    <div class="mb-3">
        <label class="form-label" for="address"><?= e(at('centers.address')) ?></label>
        <input class="form-control<?= invalid_class($errors, 'address') ?>" id="address" name="address"
               value="<?= e($form['address']) ?>" maxlength="255" aria-describedby="address-help">
        <div class="form-text" id="address-help"><?= e(at('centers.address_help')) ?></div>
        <?= field_error($errors, 'address') ?>
    </div>

    <div class="mb-3">
        <label class="form-label" for="maps_query"><?= e(at('centers.maps_query')) ?><?= required_mark() ?></label>
        <input class="form-control<?= invalid_class($errors, 'maps_query') ?>" id="maps_query" name="maps_query"
               value="<?= e($form['maps_query']) ?>" maxlength="255" required aria-describedby="maps-help">
        <div class="form-text" id="maps-help">
            <?= e(at('centers.maps_help')) ?>
            <?php if ($center['maps_query'] !== ''): ?>
                <a href="<?= e(maps_link($center['maps_query'])) ?>" target="_blank" rel="noopener"><?= e(at('centers.maps_test')) ?></a>
            <?php endif; ?>
        </div>
        <?= field_error($errors, 'maps_query') ?>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label class="form-label" for="phone"><?= e(at('centers.phone')) ?></label>
            <input class="form-control<?= invalid_class($errors, 'phone') ?>" id="phone" name="phone" type="tel"
                   value="<?= e($form['phone']) ?>" maxlength="50" aria-describedby="phone-help">
            <div class="form-text" id="phone-help"><?= e(at('centers.phone_help')) ?></div>
            <?= field_error($errors, 'phone') ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="email"><?= e(at('centers.email')) ?></label>
            <input class="form-control<?= invalid_class($errors, 'email') ?>" id="email" name="email" type="email"
                   value="<?= e($form['email']) ?>" maxlength="190" aria-describedby="email-help">
            <div class="form-text" id="email-help"><?= e(at('centers.email_help')) ?></div>
            <?= field_error($errors, 'email') ?>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label" for="accommodation_capacity"><?= e(at('centers.capacity')) ?></label>
        <input class="form-control admin-input-short<?= invalid_class($errors, 'accommodation_capacity') ?>" id="accommodation_capacity"
               name="accommodation_capacity" type="number" min="0" max="<?= MAX_CAPACITY ?>"
               value="<?= e($form['accommodation_capacity']) ?>" aria-describedby="capacity-help">
        <div class="form-text" id="capacity-help"><?= e(at('centers.capacity_help')) ?></div>
        <?= field_error($errors, 'accommodation_capacity') ?>
    </div>

    <?php if ($is_admin): ?>
        <fieldset class="admin-fieldset mb-3">
            <legend class="h6"><?= e(at('centers.admin_only')) ?></legend>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                       aria-describedby="active-help"<?= $form['is_active'] ? ' checked' : '' ?>>
                <label class="form-check-label" for="is_active"><?= e(at('centers.active')) ?></label>
                <div class="form-text" id="active-help"><?= e(at('centers.active_help')) ?></div>
            </div>
            <div>
                <label class="form-label" for="sort_order"><?= e(at('centers.sort')) ?></label>
                <input class="form-control admin-input-short<?= invalid_class($errors, 'sort_order') ?>" id="sort_order" name="sort_order"
                       type="number" min="0" max="9999" value="<?= e($form['sort_order']) ?>" aria-describedby="sort-help">
                <div class="form-text" id="sort-help"><?= e(at('centers.sort_help')) ?></div>
                <?= field_error($errors, 'sort_order') ?>
            </div>
        </fieldset>
    <?php endif; ?>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-accent"><?= e(at('common.save')) ?></button>
        <a class="btn btn-outline-secondary" href="<?= e(url('admin/centers')) ?>"><?= e(at('common.cancel')) ?></a>
    </div>
</form>
<?php require __DIR__ . '/templates/bottom.php';
