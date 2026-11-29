<?php
// Haber ekleme (/admin/news/new) ve düzenleme (/admin/news/{id}).
// Başlık ve metin her dil için ayrı girilir (İngilizce zorunlu). İsteğe bağlı
// bir görsel (JPG/PNG) ve bir dış bağlantı eklenebilir.
// Merkez kapsamı: editör yalnızca kendi merkezinin haberini açar ve kaydeder;
// genel proje haberleri (merkezi olmayan) yalnızca admin içindir.

$me     = require_login();
$active = 'news';
$scope  = user_center_scope();            // null = admin, sayı = editörün merkezi
$id     = $params['id'] ?? null;          // adresten gelen haber numarası (yeni kayıtta yok)
$is_new = $id === null;

// Varsayılan değerler (yeni haber)
$news = [
    'center_id'    => $scope,             // editör için kendi merkezi; admin için genel haber
    'published_at' => date('Y-m-d'),
    'is_published' => 1,
    'link_url'     => '',
    'image_path'   => null,
];
$translations = [];

if (!$is_new) {
    // Güvenlik (merkez kapsamı): editör yalnızca kendi merkezinin haberini bulabilir.
    // Başka merkezin veya genel bir haberin numarası yazılırsa 404 (kayıt var mı belli olmaz).
    $stmt = db()->prepare(
        'SELECT id, center_id, image_path, link_url, published_at, is_published
           FROM news WHERE id = ? AND (? IS NULL OR center_id = ?)'
    );
    $stmt->execute([$id, $scope, $scope]);
    $news = $stmt->fetch();
    if (!$news) {
        render_admin('not_found');
        exit;
    }
    $news['link_url'] = (string) $news['link_url'];
    $stmt = db()->prepare('SELECT lang, title, body FROM news_translations WHERE news_id = ?');
    $stmt->execute([$id]);
    $translations = translations_by_lang($stmt->fetchAll());
}
$old_image = $news['image_path'];         // veritabanındaki görsel (formdan asla gelmez)

// Merkez listesi: admin tüm merkezlerden seçer; editör yalnızca kendi merkezinin adını görür
$centers    = managed_centers();
$center_ids = center_ids($centers);

$errors = [];
$self_path = $is_new ? 'admin/news/new' : 'admin/news/' . (int) $id;

if (is_post()) {
    // Gönderilen veri sunucunun sınırını (post_max_size) aşarsa PHP formu tamamen boş
    // verir; "form süresi doldu" hatası yerine anlaşılır bir mesaj gösterilir.
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('danger', at('upload.too_big_total', ['mb' => upload_max_mb('image'), 'total' => upload_total_max_mb()]));
        redirect($self_path);
    }
    csrf_check();

    // --- Çeviriler: başlık en fazla 255, metin en fazla 20000 karakter ---
    [$translations, $errors] = post_translations(['title' => 255, 'body' => 20000], ['title', 'body']);
    foreach ($translations as $lang => $row) {
        // Veritabanındaki TEXT alanı en fazla 65535 bayt alır; bazı harfler 3-4 bayttır
        if (strlen($row['body']) > 65000 && !isset($errors["tr.$lang.body"])) {
            $errors["tr.$lang.body"] = at('content.too_long', ['n' => 20000]);
        }
    }

    // --- Merkez ---
    if ($scope === null) {
        // Admin: 0 = genel proje haberi, yoksa var olan bir merkez olmalı
        $cid = post_int('center_id');
        if ($cid === null || ($cid !== 0 && !in_array($cid, $center_ids, true))) {
            $errors['center_id'] = at('news.err_center');
            $news['center_id'] = null;
        } else {
            $news['center_id'] = $cid === 0 ? null : $cid;
        }
    } else {
        // Güvenlik: editörün haberi formda ne gönderilirse gönderilsin kendi merkezine kaydedilir
        $news['center_id'] = $scope;
    }

    // --- Tarih, yayın durumu, bağlantı ---
    $news['published_at'] = post_str('published_at');
    if (!valid_date($news['published_at'])) {
        $errors['published_at'] = at('common.err_date');
    }
    $news['is_published'] = isset($_POST['is_published']) ? 1 : 0;

    $news['link_url'] = post_str('link_url');
    // Güvenlik: bağlantı sitede tıklanabilir link olacağı için yalnızca http(s) adresi kabul edilir
    // ("javascript:..." gibi adresler ziyaretçinin tarayıcısında kod çalıştırabilir)
    if ($news['link_url'] !== '' && (mb_strlen($news['link_url']) > 500 || !is_http_url($news['link_url']))) {
        $errors['link_url'] = at('news.err_link');
    }

    // --- Görsel ---
    $remove_image = isset($_POST['remove_image']);
    $file = $_FILES['image'] ?? null;
    // Tek bir dosya alanı bekleniyor; "image[]" gibi dizi gönderilirse yok sayılır
    $has_file = is_array($file) && isset($file['error']) && is_int($file['error'])
        && $file['error'] !== UPLOAD_ERR_NO_FILE;

    // Dosya yalnızca diğer alanlar doğruysa kaydedilir (yarım kalan kayıtlar için diskte boş dosya kalmasın)
    $new_image = null;
    if ($has_file && !$errors) {
        $upload = store_upload($file, 'image');
        if (isset($upload['error'])) {
            $errors['image'] = $upload['error'];
        } else {
            $new_image = $upload['stored_name'];
        }
    }

    if (!$errors) {
        $image = $old_image;
        if ($new_image !== null) {
            $image = $new_image;              // yeni görsel eskisinin yerine geçer
        } elseif ($remove_image) {
            $image = null;
        }
        $link = $news['link_url'] !== '' ? $news['link_url'] : null;

        // Transaction (işlem bütünlüğü): haber ve çevirileri ya birlikte kaydedilir ya hiç
        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($is_new) {
                $stmt = $pdo->prepare(
                    'INSERT INTO news (center_id, image_path, link_url, published_at, is_published, created_by)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$news['center_id'], $image, $link, $news['published_at'], $news['is_published'], $me['id']]);
                $id = (int) $pdo->lastInsertId();
            } else {
                // Güvenlik: merkez koşulu UPDATE'te de tekrar edilir (editör başka merkezin haberini değiştiremez)
                $stmt = $pdo->prepare(
                    'UPDATE news SET center_id = ?, image_path = ?, link_url = ?, published_at = ?, is_published = ?
                      WHERE id = ? AND (? IS NULL OR center_id = ?)'
                );
                $stmt->execute([$news['center_id'], $image, $link, $news['published_at'], $news['is_published'],
                                $id, $scope, $scope]);
            }
            // Çeviriler: önce hepsi silinir, sonra yalnızca doldurulan diller eklenir
            $pdo->prepare('DELETE FROM news_translations WHERE news_id = ?')->execute([$id]);
            $stmt = $pdo->prepare('INSERT INTO news_translations (news_id, lang, title, body) VALUES (?, ?, ?, ?)');
            foreach ($translations as $lang => $row) {
                $stmt->execute([$id, $lang, $row['title'], $row['body']]);
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            delete_upload('image', $new_image);   // kayıt olmadıysa yeni dosya da kalmasın
            throw $ex;
        }

        // Eski görsel ancak kayıt başarılı olduktan sonra diskten silinir
        if ($image !== $old_image) {
            delete_upload('image', $old_image);
        }
        flash('success', $is_new ? at('news.created') : at('news.updated'));
        redirect('admin/news');
    }
}

$title = $is_new ? at('news.new') : at('news.edit');

// Dil sekmelerindeki alanlar (admin/templates/lang_tabs.php)
$lang_fields = [
    ['name' => 'title', 'label' => at('news.title_field'), 'type' => 'text', 'max' => 255, 'required' => true],
    ['name' => 'body', 'label' => at('news.body'), 'type' => 'textarea', 'max' => 20000, 'required' => true, 'rows' => 10],
];

$is_visible = !$is_new && $news['is_published'] && $news['published_at'] <= date('Y-m-d');

require __DIR__ . '/templates/top.php';
?>
<p><a class="admin-back" href="<?= e(url('admin/news')) ?>"><?= admin_icon('back') ?><?= e(at('news.title')) ?></a></p>
<h1 class="h3 mb-3"><?= e($title) ?></h1>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert"><?= e(at('common.fix_errors')) ?></div>
<?php endif; ?>

<!-- enctype="multipart/form-data": dosya gönderen formlarda gerekli -->
<form method="post" class="admin-form" novalidate enctype="multipart/form-data"
      action="<?= e(url($self_path)) ?>">
    <?= csrf_field() ?>
    <?= required_legend() ?>

    <div class="mb-3">
        <?php if ($scope === null): ?>
            <label class="form-label" for="center_id"><?= e(at('common.center')) ?><?= required_mark() ?></label>
            <select class="form-select<?= invalid_class($errors, 'center_id') ?>" id="center_id" name="center_id"
                    aria-describedby="center-help">
                <option value="0"<?= $news['center_id'] === null ? ' selected' : '' ?>><?= e(at('news.general')) ?></option>
                <?php foreach ($centers as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"<?= $news['center_id'] !== null && (int) $news['center_id'] === (int) $c['id'] ? ' selected' : '' ?>>
                        <?= e($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="form-text" id="center-help"><?= e(at('news.center_help')) ?></div>
            <?= field_error($errors, 'center_id') ?>
        <?php else: ?>
            <p class="mb-0"><?= e(at('news.your_center', ['center' => $centers[0]['name'] ?? '—'])) ?></p>
        <?php endif; ?>
    </div>

    <?php require __DIR__ . '/templates/lang_tabs.php'; ?>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label class="form-label" for="published_at"><?= e(at('news.published_at')) ?><?= required_mark() ?></label>
            <input class="form-control<?= invalid_class($errors, 'published_at') ?>" id="published_at" name="published_at"
                   type="date" value="<?= e($news['published_at']) ?>" required aria-describedby="published-help">
            <div class="form-text" id="published-help"><?= e(at('news.published_at_help')) ?></div>
            <?= field_error($errors, 'published_at') ?>
        </div>
        <div class="col-md-6 pt-md-4">
            <div class="form-check mt-md-2">
                <input class="form-check-input" type="checkbox" id="is_published" name="is_published" value="1"
                       aria-describedby="is-published-help"<?= $news['is_published'] ? ' checked' : '' ?>>
                <label class="form-check-label" for="is_published"><?= e(at('news.is_published')) ?></label>
                <div class="form-text" id="is-published-help"><?= e(at('news.is_published_help')) ?></div>
            </div>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label" for="link_url"><?= e(at('news.link_url')) ?></label>
        <input class="form-control<?= invalid_class($errors, 'link_url') ?>" id="link_url" name="link_url" type="url"
               value="<?= e($news['link_url']) ?>" maxlength="500" placeholder="https://"
               aria-describedby="link-help">
        <div class="form-text" id="link-help"><?= e(at('news.link_url_help')) ?></div>
        <?= field_error($errors, 'link_url') ?>
    </div>

    <fieldset class="admin-fieldset mb-3">
        <legend class="h6"><?= e(at('news.image')) ?></legend>
        <?php if ($old_image): ?>
            <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                <img src="<?= e(upload_url('image', $old_image)) ?>" alt="<?= e(at('news.image_current')) ?>"
                     class="news-admin-thumb">
                <div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image" value="1">
                        <label class="form-check-label" for="remove_image"><?= e(at('news.image_remove')) ?></label>
                    </div>
                    <div class="form-text"><?= e(at('news.image_replace')) ?></div>
                </div>
            </div>
        <?php endif; ?>
        <!-- MAX_FILE_SIZE: PHP çok büyük dosyayı daha baştan reddetsin (asıl kontrol sunucuda, store_upload) -->
        <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) UPLOAD_KINDS['image']['max'] ?>">
        <label class="form-label" for="image"><?= e(at('news.image_file')) ?></label>
        <input class="form-control<?= invalid_class($errors, 'image') ?>" id="image" name="image" type="file"
               accept="image/jpeg,image/png" aria-describedby="image-help">
        <div class="form-text" id="image-help">
            <?= e(at('news.image_help', ['mb' => upload_max_mb('image')])) ?>
            <?= $errors ? e(at('news.image_reselect')) : '' ?>
        </div>
        <?= field_error($errors, 'image') ?>
    </fieldset>

    <div class="d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-accent"><?= e(at('common.save')) ?></button>
        <a class="btn btn-outline-secondary" href="<?= e(url('admin/news')) ?>"><?= e(at('common.cancel')) ?></a>
        <?php if ($is_visible): ?>
            <a class="btn btn-link ms-auto" href="<?= e(url('news/' . (int) $id)) ?>" target="_blank" rel="noopener">
                <?= e(at('news.view')) ?>
            </a>
        <?php endif; ?>
    </div>
</form>
<?php require __DIR__ . '/templates/bottom.php';
