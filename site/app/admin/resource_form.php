<?php
// Materyal ekleme (/admin/resources/new) ve düzenleme (/admin/resources/{id}).
// Aynı formda: tür, merkez, yaş grubu, yayın durumu, çok dilli başlık/açıklama ve
// dil başına bir PDF (satır satır "dil + dosya"). Silme de bu sayfadan (POST) yapılır.
// Merkez kapsamı: editör yalnızca kendi merkezinin materyallerini açabilir/kaydedebilir.

$me     = require_login();
$scope  = user_center_scope();            // null = admin, sayı = editörün merkezi
$active = 'resources';
$id     = $params['id'] ?? null;          // adresten gelen materyal numarası (yeni kayıtta yok)
$is_new = $id === null;

const NEW_FILE_ROWS = 3;                  // formdaki boş "dosya ekle" satırı sayısı

// Formda gösterilecek başlangıç değerleri
$resource = ['resource_type' => 'practice_book', 'center_id' => $scope, 'age_group' => null, 'is_published' => 1];
$translations = [];
$files = [];                              // mevcut dosyalar: [dosya_no => satır]

if (!$is_new) {
    $stmt = db()->prepare('SELECT id, center_id, resource_type, age_group, is_published FROM resources WHERE id = ?');
    $stmt->execute([$id]);
    $resource = $stmt->fetch();
    // Güvenlik (merkez kapsamı): editör başka merkezin veya genel proje (NULL)
    // materyalini açamaz. 404 verilir; böylece kaydın var olduğu bile anlaşılmaz.
    if (!$resource || ($scope !== null && (int) ($resource['center_id'] ?? 0) !== $scope)) {
        render_admin('not_found');
        exit;
    }
    $stmt = db()->prepare('SELECT lang, title, description FROM resource_translations WHERE resource_id = ?');
    $stmt->execute([$id]);
    $translations = translations_by_lang($stmt->fetchAll());
    foreach (get_resource_files((int) $id) as $f) {
        $files[(int) $f['id']] = $f;
    }
}

// Merkezler (İngilizce adlarıyla). Admin listeden seçer; editör yalnızca kendi merkezini görür.
$centers = managed_centers();
$centers_by_id = [];
foreach ($centers as $c) {
    $centers_by_id[(int) $c['id']] = $c;
}

// Çoklu dosya alanından ($_FILES['new_file'] gibi) tek bir dosyayı, store_upload()'un
// beklediği tek dosya biçiminde çıkarır. Dosya seçilmemişse null.
function file_from_multi(string $field, $key): ?array
{
    $f = $_FILES[$field] ?? null;
    if (!is_array($f) || !isset($f['error']) || !is_array($f['error']) || !isset($f['error'][$key])
        || is_array($f['error'][$key])) {
        return null;
    }
    if ((int) $f['error'][$key] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    return [
        'name'     => $f['name'][$key] ?? '',
        'tmp_name' => $f['tmp_name'][$key] ?? '',
        'error'    => (int) $f['error'][$key],
        'size'     => (int) ($f['size'][$key] ?? 0),
    ];
}

$errors = [];
$self_path = $is_new ? 'admin/resources/new' : 'admin/resources/' . (int) $id;

if (is_post()) {
    // Toplam yükleme sunucunun sınırını (post_max_size) aşarsa PHP formu tamamen
    // boş verir; CSRF hatası yerine anlaşılır bir mesaj gösterilir. Hiçbir şey kaydedilmez.
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('danger', at('upload.too_big_total', ['mb' => upload_max_mb('pdf'), 'total' => upload_total_max_mb()]));
        redirect($self_path);
    }
    csrf_check();

    // --- Silme ---
    if (!$is_new && post_str('action') === 'delete') {
        // Kayıt silinince çevirileri ve dosya satırları da silinir (ON DELETE CASCADE);
        // diskteki PDF'ler ayrıca silinir.
        // Güvenlik: merkez koşulu DELETE'te de tekrar edilir (yukarıdaki kontrole ek güvence)
        db()->prepare('DELETE FROM resources WHERE id = ? AND (? IS NULL OR center_id = ?)')
            ->execute([$id, $scope, $scope]);
        foreach ($files as $f) {
            delete_upload('pdf', $f['stored_name']);
        }
        flash('success', at('resources.deleted'));
        redirect('admin/resources');
    }

    // --- Formdan gelen değerler ---
    $resource['resource_type'] = post_str('resource_type');
    $resource['age_group']     = post_str('age_group');
    $resource['is_published']  = isset($_POST['is_published']) ? 1 : 0;
    if ($scope !== null) {
        // Güvenlik: editörün materyali HER ZAMAN kendi merkezine kaydedilir;
        // formdan gelen merkez değeri dikkate alınmaz (form elle değiştirilebilir).
        $resource['center_id'] = $scope;
    } else {
        $resource['center_id'] = post_str('center_id') === '' ? null : post_int('center_id');
    }

    // --- Sunucu tarafı doğrulama ---
    if (!in_array($resource['resource_type'], RESOURCE_TYPES, true)) {
        $errors['resource_type'] = at('resources.err_type');
        $resource['resource_type'] = 'practice_book';
    }
    if ($scope === null && post_str('center_id') !== ''
        && ($resource['center_id'] === null || !isset($centers_by_id[$resource['center_id']]))) {
        $errors['center_id'] = at('resources.err_center');
        $resource['center_id'] = null;
    }
    if ($resource['age_group'] === '') {
        $resource['age_group'] = null;
    } elseif (!in_array($resource['age_group'], RESOURCE_AGE_GROUPS, true)) {
        $errors['age_group'] = at('resources.err_age');
        $resource['age_group'] = null;
    }

    [$translations, $tr_errors] = post_translations(['title' => 255, 'description' => 5000], ['title']);
    $errors += $tr_errors;

    // --- Dosya planı: hangi dosya hangi dil için, hangi eski dosyanın yerine ---
    // Burada henüz hiçbir dosya kaydedilmez; önce her şey doğrulanır.
    $planned = [];                        // [['lang', 'file', 'key' (hata anahtarı), 'replaces' (eski dosya no / null)]]
    $files_by_lang = [];
    foreach ($files as $fid => $f) {
        $files_by_lang[$f['lang']] = $fid;
    }

    // Silinecek dosyalar: yalnızca bu materyale ait numaralar kabul edilir
    $remove_ids = [];
    $raw_remove = $_POST['remove_file'] ?? [];
    foreach (is_array($raw_remove) ? $raw_remove : [] as $v) {
        if (is_string($v) && ctype_digit($v) && isset($files[(int) $v])) {
            $remove_ids[(int) $v] = true;
        }
    }

    // Mevcut bir dosyanın yerine yenisi ("Replace")
    foreach ($files as $fid => $f) {
        $upload = file_from_multi('replace_file', $fid);
        if ($upload === null) {
            continue;
        }
        if (isset($remove_ids[$fid])) {
            $errors['file.' . $fid] = at('resources.err_replace_remove');
            continue;
        }
        $planned[] = ['lang' => $f['lang'], 'file' => $upload, 'key' => 'file.' . $fid, 'replaces' => $fid];
    }

    // Yeni satırlar ("dil + PDF")
    $raw_langs = $_POST['new_file_lang'] ?? [];
    $raw_langs = is_array($raw_langs) ? $raw_langs : [];
    for ($i = 0; $i < NEW_FILE_ROWS; $i++) {
        $lang   = is_string($raw_langs[$i] ?? null) ? $raw_langs[$i] : '';
        $upload = file_from_multi('new_file', $i);
        if ($upload === null && $lang === '') {
            continue;                     // boş satır
        }
        if ($upload === null) {
            $errors['new_file.' . $i] = at('resources.err_file_missing');
            continue;
        }
        // Güvenlik: dil yalnızca listedeki dillerden biri olabilir
        if (!array_key_exists($lang, LANGUAGES)) {
            $errors['new_file.' . $i] = at('resources.err_file_lang');
            continue;
        }
        // Bu dilde zaten dosya varsa yenisi onun yerine geçer
        $planned[] = ['lang' => $lang, 'file' => $upload, 'key' => 'new_file.' . $i, 'replaces' => $files_by_lang[$lang] ?? null];
    }

    // Aynı dil için iki dosya seçilmesin (her dilde en fazla bir PDF)
    $seen_langs = [];
    foreach ($planned as $p) {
        if (isset($seen_langs[$p['lang']])) {
            $errors[$p['key']] = at('resources.err_file_dup', ['lang' => LANGUAGES[$p['lang']]]);
        }
        $seen_langs[$p['lang']] = true;
    }

    // --- Dosyaları kaydet (yalnızca formun geri kalanı doğruysa) ---
    // store_upload() türü içerikten kontrol eder, boyutu sınırlar, adı rastgele verir.
    $stored = [];                         // bu istekte diske yazılan yeni dosyalar
    if (!$errors) {
        foreach ($planned as $n => $p) {
            $result = store_upload($p['file'], 'pdf');
            if (isset($result['error'])) {
                $errors[$p['key']] = $result['error'];
            } else {
                $stored[$n] = $result;
            }
        }
        // Bir dosya bile hatalıysa hiçbir şey kaydedilmez; yeni yazılanlar geri silinir
        if ($errors) {
            foreach ($stored as $s) {
                delete_upload('pdf', $s['stored_name']);
            }
            $stored = [];
        }
    }

    if (!$errors) {
        $pdo = db();
        $old_names = [];                  // işlem bitince diskten silinecek eski dosyalar
        // Transaction (işlem bütünlüğü): ya hepsi kaydedilir ya hiçbiri
        $pdo->beginTransaction();
        try {
            if ($is_new) {
                $stmt = $pdo->prepare(
                    'INSERT INTO resources (center_id, resource_type, age_group, is_published) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$resource['center_id'], $resource['resource_type'], $resource['age_group'], $resource['is_published']]);
                $id = (int) $pdo->lastInsertId();
            } else {
                // Güvenlik: merkez koşulu UPDATE'te de tekrar edilir (editör başka merkezin kaydını değiştiremez)
                $stmt = $pdo->prepare(
                    'UPDATE resources SET center_id = ?, resource_type = ?, age_group = ?, is_published = ?
                      WHERE id = ? AND (? IS NULL OR center_id = ?)'
                );
                $stmt->execute([$resource['center_id'], $resource['resource_type'], $resource['age_group'],
                                $resource['is_published'], $id, $scope, $scope]);
            }

            // Çeviriler: eskiler silinir, yalnızca doldurulan diller yeniden yazılır
            $pdo->prepare('DELETE FROM resource_translations WHERE resource_id = ?')->execute([$id]);
            $stmt = $pdo->prepare('INSERT INTO resource_translations (resource_id, lang, title, description) VALUES (?, ?, ?, ?)');
            foreach ($translations as $lang => $row) {
                $stmt->execute([$id, $lang, $row['title'], $row['description'] !== '' ? $row['description'] : null]);
            }

            // Silinen ve yerine yenisi konan dosyaların satırları
            $delete_file = $pdo->prepare('DELETE FROM resource_files WHERE id = ? AND resource_id = ?');
            foreach ($stored as $n => $s) {
                $fid = $planned[$n]['replaces'];
                if ($fid !== null) {
                    $remove_ids[$fid] = true;
                }
            }
            foreach (array_keys($remove_ids) as $fid) {
                $delete_file->execute([$fid, $id]);
                $old_names[] = $files[$fid]['stored_name'];
            }

            // Yeni dosya satırları
            $stmt = $pdo->prepare(
                'INSERT INTO resource_files (resource_id, lang, stored_name, original_name, size_bytes) VALUES (?, ?, ?, ?, ?)'
            );
            foreach ($stored as $n => $s) {
                $stmt->execute([$id, $planned[$n]['lang'], $s['stored_name'], $s['original_name'], $s['size']]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            // Veritabanı hatası: değişiklikler geri alınır, yeni yüklenen dosyalar silinir
            $pdo->rollBack();
            foreach ($stored as $s) {
                delete_upload('pdf', $s['stored_name']);
            }
            throw $e;
        }

        // Eski dosyalar ancak kayıt başarıyla bittikten sonra diskten silinir
        foreach ($old_names as $name) {
            delete_upload('pdf', $name);
        }
        flash('success', at('resources.saved'));
        // Kaydettikten sonra düzenleme sayfasına dönülür: kalıcı link orada görünür
        redirect('admin/resources/' . $id);
    }
}

// Sitede görünüyor mu? (yayında + en az bir dosya + merkez aktif veya genel proje)
$visible = !$is_new && (int) $resource['is_published'] === 1 && $files
    && ($resource['center_id'] === null || !empty($centers_by_id[(int) $resource['center_id']]['is_active']));

$resource_id = (int) $id;
$title = $is_new ? at('resources.new') : at('resources.edit');
require __DIR__ . '/templates/top.php';
?>
<p><a class="admin-back" href="<?= e(url('admin/resources')) ?>"><?= admin_icon('back') ?><?= e(at('resources.title')) ?></a></p>
<h1 class="h3 mb-3"><?= e($title) ?></h1>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">
        <?= e(at('common.fix_errors')) ?> <?= e(at('resources.files_not_saved')) ?>
    </div>
<?php endif; ?>

<?php if (!$is_new): ?>
    <!-- Kalıcı link: QR kodlar bu adrese gider; adres hiçbir zaman değişmez -->
    <div class="admin-form permalink-box mb-3">
        <label class="form-label fw-bold" for="permalink"><?= e(at('resources.permalink')) ?></label>
        <input class="form-control permalink-input" id="permalink" type="text" readonly
               value="<?= e(resource_permalink($resource_id)) ?>" aria-describedby="permalink-help">
        <div class="form-text" id="permalink-help"><?= e(at('resources.permalink_help')) ?></div>
        <p class="mb-0 mt-2 small">
            <?php if ($visible): ?>
                <span class="badge text-bg-success"><?= e(at('resources.visible_yes')) ?></span>
                <a class="ms-2" href="<?= e(url('r/' . $resource_id)) ?>" target="_blank" rel="noopener"><?= e(at('resources.view_on_site')) ?></a>
            <?php else: ?>
                <span class="badge text-bg-warning text-wrap text-start"><?= e(at('resources.visible_no')) ?></span>
            <?php endif; ?>
        </p>
    </div>
<?php endif; ?>

<form method="post" class="admin-form" novalidate enctype="multipart/form-data" action="<?= e(url($self_path)) ?>">
    <?= csrf_field() ?>
    <?= required_legend() ?>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <label class="form-label" for="resource_type"><?= e(at('resources.type')) ?><?= required_mark() ?></label>
            <select class="form-select<?= invalid_class($errors, 'resource_type') ?>" id="resource_type" name="resource_type">
                <?php foreach (RESOURCE_TYPES as $type): ?>
                    <option value="<?= e($type) ?>"<?= $resource['resource_type'] === $type ? ' selected' : '' ?>>
                        <?= e(at('resources.type.' . $type)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'resource_type') ?>
        </div>
        <div class="col-md-4">
            <?php if ($scope === null): ?>
                <label class="form-label" for="center_id"><?= e(at('resources.center')) ?></label>
                <select class="form-select<?= invalid_class($errors, 'center_id') ?>" id="center_id" name="center_id"
                        aria-describedby="center-help">
                    <option value=""><?= e(at('resources.project_wide')) ?></option>
                    <?php foreach ($centers as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"<?= $resource['center_id'] !== null && (int) $resource['center_id'] === (int) $c['id'] ? ' selected' : '' ?>>
                            <?= e($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text" id="center-help"><?= e(at('resources.center_help_admin')) ?></div>
            <?php else: ?>
                <!-- Editör merkez seçemez; kayıt sunucuda zaten kendi merkezine yazılır.
                     Uzun merkez adı kesilmesin diye kutu değil düz metin. -->
                <div class="form-label"><?= e(at('resources.center')) ?></div>
                <p class="admin-fixed-value mb-1"><?= e($centers_by_id[$scope]['name'] ?? '') ?></p>
                <div class="form-text"><?= e(at('resources.center_help_editor')) ?></div>
            <?php endif; ?>
            <?= field_error($errors, 'center_id') ?>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="age_group"><?= e(at('resources.age_group')) ?></label>
            <select class="form-select<?= invalid_class($errors, 'age_group') ?>" id="age_group" name="age_group"
                    aria-describedby="age-help">
                <option value=""><?= e(at('resources.age_none')) ?></option>
                <?php foreach (RESOURCE_AGE_GROUPS as $age): ?>
                    <option value="<?= e($age) ?>"<?= $resource['age_group'] === $age ? ' selected' : '' ?>><?= e($age) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="form-text" id="age-help"><?= e(at('resources.age_help')) ?></div>
            <?= field_error($errors, 'age_group') ?>
        </div>
    </div>

    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" id="is_published" name="is_published" value="1"
               aria-describedby="published-help"<?= $resource['is_published'] ? ' checked' : '' ?>>
        <label class="form-check-label" for="is_published"><?= e(at('resources.published')) ?></label>
        <div class="form-text" id="published-help"><?= e(at('resources.published_help')) ?></div>
    </div>

    <?php
    $lang_fields = [
        ['name' => 'title', 'label' => at('resources.f_title'), 'type' => 'text', 'max' => 255, 'required' => true],
        ['name' => 'description', 'label' => at('resources.f_description'), 'type' => 'textarea', 'max' => 5000, 'required' => false, 'rows' => 5],
    ];
    require __DIR__ . '/templates/lang_tabs.php';
    ?>

    <fieldset class="admin-fieldset mb-3">
        <legend class="h6"><?= e(at('resources.files_legend')) ?></legend>
        <p class="form-text mt-0"><?= e(at('resources.files_help', ['mb' => upload_max_mb('pdf')])) ?></p>
        <p class="form-text"><strong><?= e(at('resources.visible_rule')) ?></strong></p>

        <?php if ($files): ?>
            <h2 class="h6 mt-3"><?= e(at('resources.existing_files')) ?></h2>
            <?php foreach (sort_resource_files(array_values($files), DEFAULT_LANG) as $f):
                $fid = (int) $f['id'];
            ?>
                <div class="resource-file-row">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="badge text-bg-light border"><?= e(strtoupper($f['lang'])) ?></span>
                        <strong lang="<?= e($f['lang']) ?>"><?= e(LANGUAGES[$f['lang']] ?? $f['lang']) ?></strong>
                        <a href="<?= e(upload_url('pdf', $f['stored_name'])) ?>" target="_blank" rel="noopener"
                           type="application/pdf" class="text-break"><?= e($f['original_name']) ?></a>
                        <span class="small text-muted">
                            <?= e(format_file_size((int) $f['size_bytes'])) ?> ·
                            <?= e(at('resources.file_uploaded', ['date' => admin_date($f['uploaded_at'])])) ?>
                        </span>
                    </div>
                    <div class="row g-2 align-items-end">
                        <div class="col-md-8">
                            <label class="form-label small mb-1" for="replace-<?= $fid ?>"><?= e(at('resources.file_replace')) ?></label>
                            <input class="form-control form-control-sm<?= invalid_class($errors, 'file.' . $fid) ?>" type="file"
                                   id="replace-<?= $fid ?>" name="replace_file[<?= $fid ?>]" accept="application/pdf,.pdf">
                        </div>
                        <div class="col-md-4">
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="checkbox" id="remove-<?= $fid ?>" name="remove_file[]"
                                       value="<?= $fid ?>"<?= isset($_POST['remove_file']) && is_array($_POST['remove_file']) && in_array((string) $fid, $_POST['remove_file'], true) ? ' checked' : '' ?>>
                                <label class="form-check-label" for="remove-<?= $fid ?>"><?= e(at('resources.file_remove')) ?></label>
                            </div>
                        </div>
                    </div>
                    <?= field_error($errors, 'file.' . $fid) ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <h2 class="h6 mt-3"><?= e(at('resources.add_files')) ?></h2>
        <?php
        $posted_langs = isset($_POST['new_file_lang']) && is_array($_POST['new_file_lang']) ? $_POST['new_file_lang'] : [];
        for ($i = 0; $i < NEW_FILE_ROWS; $i++):
            $row_lang = is_string($posted_langs[$i] ?? null) ? $posted_langs[$i] : '';
        ?>
            <div class="resource-file-row">
                <p class="small fw-semibold mb-2"><?= e(at('resources.add_row', ['n' => $i + 1])) ?></p>
                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label small mb-1" for="new-lang-<?= $i ?>"><?= e(at('resources.file_lang')) ?></label>
                        <select class="form-select form-select-sm<?= invalid_class($errors, 'new_file.' . $i) ?>"
                                id="new-lang-<?= $i ?>" name="new_file_lang[<?= $i ?>]">
                            <option value=""><?= e(at('resources.choose_lang')) ?></option>
                            <?php foreach (LANGUAGES as $code => $name): ?>
                                <option value="<?= e($code) ?>"<?= $row_lang === $code ? ' selected' : '' ?>>
                                    <?= e($name . ' (' . strtoupper($code) . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small mb-1" for="new-file-<?= $i ?>"><?= e(at('resources.file_pdf')) ?></label>
                        <input class="form-control form-control-sm<?= invalid_class($errors, 'new_file.' . $i) ?>" type="file"
                               id="new-file-<?= $i ?>" name="new_file[<?= $i ?>]" accept="application/pdf,.pdf">
                    </div>
                </div>
                <?= field_error($errors, 'new_file.' . $i) ?>
            </div>
        <?php endfor; ?>
    </fieldset>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-accent"><?= e(at('common.save')) ?></button>
        <a class="btn btn-outline-secondary" href="<?= e(url('admin/resources')) ?>"><?= e(at('common.cancel')) ?></a>
    </div>
</form>

<?php if (!$is_new): ?>
    <!-- Silme ayrı bir küçük formdur (iç içe form olmaz); POST + CSRF + onay sorusu -->
    <form method="post" class="admin-form admin-danger-zone mt-3" action="<?= e(url($self_path)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <p class="small text-muted mb-2"><?= e(at('resources.delete_help')) ?></p>
        <button type="submit" class="btn btn-outline-danger btn-sm"
                data-confirm="<?= e(at('common.confirm_delete')) ?>"><?= e(at('resources.delete')) ?></button>
    </form>
<?php endif; ?>
<?php require __DIR__ . '/templates/bottom.php';
