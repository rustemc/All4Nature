<?php
// Bir materyalin PDF indirme düğmeleri (Resources listesi ve /r/{id} sayfası ortak kullanır).
// Çağırmadan önce $res_files (materyalin dosya satırları) ve $res_title_en (İngilizce
// başlık; indirilen dosyanın adı için) ayarlanır.
// Sitenin o anki dilindeki dosya en başta ve vurgulu (koyu yeşil) gösterilir.
// download="...": tarayıcı dosyayı sunucudaki rastgele ad yerine okunur bir adla kaydeder.

$res_lang = current_lang();
?>
<ul class="resource-downloads list-unstyled mb-0">
    <?php foreach (sort_resource_files($res_files, $res_lang) as $rf): ?>
        <li>
            <a class="btn btn-sm <?= $rf['lang'] === $res_lang ? 'btn-accent' : 'btn-ghost' ?>"
               href="<?= e(upload_url('pdf', $rf['stored_name'])) ?>" type="application/pdf"
               hreflang="<?= e($rf['lang']) ?>"
               download="<?= e(resource_download_name($res_title_en, $rf['lang'])) ?>">
                <span lang="<?= e($rf['lang']) ?>"><?= e(LANGUAGES[$rf['lang']] ?? $rf['lang']) ?></span>
                <span class="resource-file-meta"><?= e(t('resources.file_meta', ['size' => format_file_size((int) $rf['size_bytes'])])) ?></span>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
