<?php
// Tek materyalin kalıcı sayfası: /r/{id}. Merkezlerdeki panolarda basılı QR kodlar
// bu adrese gider. Başlık, açıklama, tür, yaş grubu, merkez ve tüm PDF indirme düğmeleri.
//
// !!! DİKKAT: BU ADRES (/r/{numara}) 10 YIL BOYUNCA DEĞİŞTİRİLMEMELİ !!!
// QR kodlar basıldıktan sonra değiştirilemez. routes.php'deki 'r/{id}' satırının adını,
// bu dosyanın adını veya materyal numaralarını (resources.id) değiştirme. Materyal
// silinirse adresi de ölür; bunun yerine yeni PDF yüklemek veya yayından kaldırmak tercih edilmeli.
//
// Bulunamayan, yayında olmayan, hiç dosyası olmayan veya pasif bir merkezin materyali: 404.


$resource = get_public_resource((int) ($params['id'] ?? 0));
if ($resource === null) {
    not_found();
}
$res_files    = get_resource_files((int) $resource['id']);
$res_title_en = $resource['title_en'];         // indirilen dosyanın adı için (templates/resource_downloads.php)

$page_title = $resource['title'];
$active_nav = 'resources';

require APP_DIR . '/templates/header.php';
?>
<section class="page-head">
    <div class="container">
        <a href="<?= e(url('resources')) ?>" class="back-link"><?= e(t('resources.back')) ?></a>
        <p class="center-country mt-3"><?= e(t('resources.type.' . $resource['resource_type'])) ?></p>
        <h1<?= lang_attr($resource['title_lang']) ?>><?= e($resource['title']) ?></h1>
    </div>
</section>

<section class="section">
    <div class="container">
        <!-- g-4 g-lg-5: telefonda daha dar boşluk: g-5 kenardan taşıp yatay kaydırma çıkarıyordu -->
        <div class="row g-4 g-lg-5">
            <div class="col-lg-7">
                <?php if (!empty($resource['description'])): ?>
                    <!-- nl2br: açıklamadaki satır sonlarını korur; e() önce çalıştığı için güvenli -->
                    <p<?= lang_attr($resource['description_lang']) ?>><?= nl2br(e($resource['description'])) ?></p>
                <?php endif; ?>
                <dl class="center-meta mt-4">
                    <dt><?= e(t('resources.type')) ?></dt>
                    <dd><?= e(t('resources.type.' . $resource['resource_type'])) ?></dd>
                    <dt><?= e(t('resources.center')) ?></dt>
                    <dd>
                        <?php if ($resource['center_id'] === null): ?>
                            <?= e(t('resources.project_wide')) ?>
                        <?php else: ?>
                            <a href="<?= e(url('centers/' . $resource['center_slug'])) ?>"><?= e($resource['center_name']) ?></a>
                        <?php endif; ?>
                    </dd>
                    <?php if ($resource['age_group'] !== null): ?>
                        <dt><?= e(t('resources.age_group')) ?></dt>
                        <dd><?= e(t('resources.age', ['range' => $resource['age_group']])) ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
            <div class="col-lg-5">
                <div class="info-panel resource-panel">
                    <h2 class="h5"><?= e(t('resources.downloads')) ?></h2>
                    <?php require APP_DIR . '/templates/resource_downloads.php'; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
