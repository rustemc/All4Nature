<?php
// Tek haberin sayfası: /news/{id}. Görsel, tarih, merkez, tam metin ve
// (varsa) dış bağlantı. Gizli, ileri tarihli veya olmayan haber için 404.


$item = get_public_news_item((int) ($params['id'] ?? 0));
if ($item === null) {
    not_found();
}

$page_title = $item['title'];
$active_nav = 'news';

require APP_DIR . '/templates/header.php';
?>
<section class="page-head">
    <div class="container">
        <a href="<?= e(url('news')) ?>" class="back-link"><?= e(t('news.back')) ?></a>
        <p class="news-card-meta mt-3">
            <time datetime="<?= e($item['published_at']) ?>"><?= e(format_date($item['published_at'])) ?></time>
            <?php if ($item['center_id'] !== null): ?>
                <a class="news-source" href="<?= e(url('centers/' . $item['center_slug'])) ?>"><?= e($item['center_name']) ?></a>
            <?php else: ?>
                <span class="news-source"><?= e(t('news.project')) ?></span>
            <?php endif; ?>
        </p>
        <h1 class="news-title"<?= lang_attr($item['title_lang']) ?>><?= e($item['title']) ?></h1>
    </div>
</section>

<section class="section">
    <div class="container">
        <article class="news-article">
            <?php if (!empty($item['image_path'])): ?>
                <!-- alt="": başlık hemen üstte yazılı; ekran okuyucu aynı metni iki kez okumasın -->
                <img class="news-article-img" src="<?= e(upload_url('image', $item['image_path'])) ?>" alt="">
            <?php endif; ?>

            <!-- nl2br: metindeki satır sonlarını korur; e() önce çalıştığı için güvenli -->
            <div class="news-body"<?= lang_attr($item['body_lang']) ?>><?= nl2br(e($item['body'])) ?></div>

            <?php if (!empty($item['link_url']) && is_http_url($item['link_url'])): ?>
                <p class="mt-4">
                    <!-- rel="noopener": açılan dış site bu sayfaya erişemesin -->
                    <a class="btn btn-ghost" href="<?= e($item['link_url']) ?>" target="_blank" rel="noopener">
                        <?= e(t('news.more_info')) ?><span class="visually-hidden"> <?= e(t('opens_new_tab')) ?></span>
                    </a>
                </p>
            <?php endif; ?>

            <p class="mt-5"><a href="<?= e(url('news')) ?>" class="back-link"><?= e(t('news.back')) ?></a></p>
        </article>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
