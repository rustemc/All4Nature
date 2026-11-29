<?php
// "Resources" sayfası: yayındaki materyallerin (practice book, rehber, rapor) kartları
// ve her birinin dil dil PDF indirme düğmeleri. Süzgeçler (tür, merkez, dosya dili,
// yaş grubu) basit bir GET formudur; JavaScript olmadan da çalışır.


$page_title = t('resources.title');
$active_nav = 'resources';
$centers    = get_centers();               // yalnızca aktif merkezler

// Adresten gelen süzgeç değeri: yalnızca izin verilen listedeyse kabul edilir,
// değilse boş ('' = hepsi) sayılır. Güvenlik: kullanıcı adrese istediğini yazabilir.
function resource_filter(string $name, array $allowed): string
{
    $v = $_GET[$name] ?? '';
    return (is_string($v) && in_array($v, $allowed, true)) ? $v : '';
}

// Not: dil süzgecinin adı "file_lang"; "lang" adı sitenin dilini değiştirdiği için kullanılmaz.
$filters = [
    'type'      => resource_filter('type', RESOURCE_TYPES),
    'center'    => resource_filter('center', array_column($centers, 'slug')),
    'file_lang' => resource_filter('file_lang', array_keys(LANGUAGES)),
    'age'       => resource_filter('age', RESOURCE_AGE_GROUPS),
];
$is_filtered = implode('', $filters) !== '';

$resources = get_public_resources($filters);
$all_files = get_public_resource_files();

require APP_DIR . '/templates/header.php';
?>
<section class="page-head">
    <div class="container">
        <h1><?= e(t('resources.title')) ?></h1>
        <p class="lead"><?= e(t('resources.intro')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <form method="get" action="<?= e(url('resources')) ?>" class="resource-filters mb-4"
              aria-labelledby="resource-filter-heading">
            <h2 class="visually-hidden" id="resource-filter-heading"><?= e(t('resources.filter_heading')) ?></h2>
            <div class="row g-3 align-items-end">
                <div class="col-6 col-lg">
                    <label class="form-label" for="f-type"><?= e(t('resources.filter_type')) ?></label>
                    <select class="form-select" id="f-type" name="type">
                        <option value=""><?= e(t('resources.filter_all')) ?></option>
                        <?php foreach (RESOURCE_TYPES as $type): ?>
                            <option value="<?= e($type) ?>"<?= $filters['type'] === $type ? ' selected' : '' ?>>
                                <?= e(t('resources.type.' . $type)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-lg">
                    <label class="form-label" for="f-center"><?= e(t('resources.filter_center')) ?></label>
                    <select class="form-select" id="f-center" name="center">
                        <option value=""><?= e(t('resources.filter_all')) ?></option>
                        <?php foreach ($centers as $c): ?>
                            <option value="<?= e($c['slug']) ?>"<?= $filters['center'] === $c['slug'] ? ' selected' : '' ?>>
                                <?= e($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-lg">
                    <label class="form-label" for="f-lang"><?= e(t('resources.filter_lang')) ?></label>
                    <select class="form-select" id="f-lang" name="file_lang">
                        <option value=""><?= e(t('resources.filter_all')) ?></option>
                        <?php foreach (LANGUAGES as $code => $name): ?>
                            <option value="<?= e($code) ?>" lang="<?= e($code) ?>"<?= $filters['file_lang'] === $code ? ' selected' : '' ?>>
                                <?= e($name) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-lg">
                    <label class="form-label" for="f-age"><?= e(t('resources.filter_age')) ?></label>
                    <select class="form-select" id="f-age" name="age">
                        <option value=""><?= e(t('resources.filter_all')) ?></option>
                        <?php foreach (RESOURCE_AGE_GROUPS as $age): ?>
                            <option value="<?= e($age) ?>"<?= $filters['age'] === $age ? ' selected' : '' ?>>
                                <?= e(t('resources.age', ['range' => $age])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-lg-auto d-flex flex-wrap align-items-center gap-3">
                    <button type="submit" class="btn btn-accent"><?= e(t('resources.filter_apply')) ?></button>
                    <?php if ($is_filtered): ?>
                        <a href="<?= e(url('resources')) ?>"><?= e(t('resources.filter_clear')) ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <?php if (!$resources): ?>
            <p class="text-muted-strong"><?= e(t($is_filtered ? 'resources.none_filtered' : 'resources.none')) ?></p>
        <?php else: ?>
            <p class="text-muted-strong"><?= e(t('resources.count', ['n' => count($resources)])) ?></p>
            <div class="row g-4">
                <?php foreach ($resources as $r):
                    $rid       = (int) $r['id'];
                    $res_files = $all_files[$rid] ?? [];
                    $desc      = (string) ($r['description'] ?? '');
                    $res_title_en = $r['title_en'];   // indirilen dosyanın adı için
                ?>
                    <div class="col-md-6 col-lg-4">
                        <article class="center-card resource-card h-100">
                            <p class="center-country"><?= e(t('resources.type.' . $r['resource_type'])) ?></p>
                            <h2 class="h5"<?= lang_attr($r['title_lang']) ?>><a href="<?= e(url('r/' . $rid)) ?>"><?= e($r['title']) ?></a></h2>
                            <p class="resource-meta">
                                <?= e($r['center_id'] === null ? t('resources.project_wide') : $r['center_name']) ?>
                                <?php if ($r['age_group'] !== null): ?>
                                    <span aria-hidden="true">·</span> <?= e(t('resources.age', ['range' => $r['age_group']])) ?>
                                <?php endif; ?>
                            </p>
                            <?php if ($desc !== ''): ?>
                                <!-- Kartta açıklamanın yalnızca başı görünür; tamamı /r/{id} sayfasında -->
                                <p class="resource-desc"<?= lang_attr($r['description_lang']) ?>><?= e(excerpt($desc, 220)) ?></p>
                            <?php endif; ?>
                            <div class="mt-auto">
                                <h3 class="resource-dl-title"><?= e(t('resources.downloads')) ?></h3>
                                <?php require APP_DIR . '/templates/resource_downloads.php'; ?>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
