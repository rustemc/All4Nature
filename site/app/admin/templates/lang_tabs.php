<?php
// Çok dilli içerik alanları: her dil için bir sekme. İngilizce sekmesi zorunlu
// (kırmızı yıldız), diğerleri isteğe bağlı. Formun içinde require ile çağrılır.
// Çağırmadan önce şunlar ayarlanır:
//   $lang_fields  = [['name' => 'title', 'label' => 'Title', 'type' => 'text', 'max' => 255, 'required' => true],
//                    ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'max' => 5000, 'required' => false]];
//   $translations = ['en' => ['title' => '...'], ...]   (formda gösterilecek değerler)
//   $errors       = post_translations() hataları dahil hata listesi
// JavaScript kapalıysa sekmeler alt alta açık görünür (Bootstrap davranışı değil, admin.css).

$tab_prefix = $tab_prefix ?? 'lt';
?>
<div class="lang-tabs-wrap mb-3">
    <p class="form-text mb-2"><?= e(at('content.lang_intro')) ?></p>
    <ul class="nav nav-tabs lang-tabs" role="tablist">
        <?php foreach (LANGUAGES as $code => $name): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link<?= $code === DEFAULT_LANG ? ' active' : '' ?><?= lang_has_error($errors, $code) ? ' text-danger' : '' ?>"
                        id="<?= e($tab_prefix . '-tab-' . $code) ?>" data-bs-toggle="tab"
                        data-bs-target="#<?= e($tab_prefix . '-pane-' . $code) ?>" type="button" role="tab"
                        aria-controls="<?= e($tab_prefix . '-pane-' . $code) ?>"
                        aria-selected="<?= $code === DEFAULT_LANG ? 'true' : 'false' ?>" lang="<?= e($code) ?>">
                    <?= e($name) ?>
                    <?php if ($code === DEFAULT_LANG): ?>
                        <span class="req" aria-hidden="true">*</span>
                        <span class="visually-hidden">(<?= e(at('common.required')) ?>)</span>
                    <?php elseif (lang_is_filled($translations, $code, $lang_fields)): ?>
                        <span class="badge text-bg-light border ms-1"><?= e(at('content.filled')) ?></span>
                    <?php endif; ?>
                </button>
            </li>
        <?php endforeach; ?>
    </ul>
    <div class="tab-content lang-panes">
        <?php foreach (LANGUAGES as $code => $name): ?>
            <div class="tab-pane fade<?= $code === DEFAULT_LANG ? ' show active' : '' ?>"
                 id="<?= e($tab_prefix . '-pane-' . $code) ?>" role="tabpanel"
                 aria-labelledby="<?= e($tab_prefix . '-tab-' . $code) ?>" tabindex="0">
                <?php if ($code !== DEFAULT_LANG): ?>
                    <p class="form-text"><?= e(at('content.lang_optional', ['lang' => $name])) ?></p>
                <?php endif; ?>
                <?php foreach ($lang_fields as $f):
                    $fid   = $tab_prefix . '-' . $code . '-' . $f['name'];
                    $fname = 'tr[' . $code . '][' . $f['name'] . ']';
                    $value = $translations[$code][$f['name']] ?? '';
                    $ekey  = 'tr.' . $code . '.' . $f['name'];
                    $req   = $f['required'] && $code === DEFAULT_LANG;
                ?>
                    <div class="mb-3">
                        <label class="form-label" for="<?= e($fid) ?>">
                            <?= e($f['label']) ?><?= $req ? ' <span class="req" aria-hidden="true">*</span>' : '' ?>
                        </label>
                        <?php if ($f['type'] === 'textarea'): ?>
                            <textarea class="form-control<?= invalid_class($errors, $ekey) ?>" id="<?= e($fid) ?>"
                                      name="<?= e($fname) ?>" rows="<?= (int) ($f['rows'] ?? 6) ?>" lang="<?= e($code) ?>"
                                      maxlength="<?= (int) $f['max'] ?>"<?= $req ? ' required' : '' ?>><?= e($value) ?></textarea>
                        <?php else: ?>
                            <input class="form-control<?= invalid_class($errors, $ekey) ?>" id="<?= e($fid) ?>"
                                   name="<?= e($fname) ?>" value="<?= e($value) ?>" lang="<?= e($code) ?>"
                                   maxlength="<?= (int) $f['max'] ?>"<?= $req ? ' required' : '' ?>>
                        <?php endif; ?>
                        <?= field_error($errors, $ekey) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
