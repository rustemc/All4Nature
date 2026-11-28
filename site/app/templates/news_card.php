<?php
// Tek haber kartı: görsel (varsa), tarih, merkez adı, başlık ve kısa özet.
// /news listesi ve ana sayfadaki "son haberler" bunu kullanır.
// Çağırmadan önce: $n (get_public_news() satırı), $card_heading ('h2' veya 'h3').

$card_heading = $card_heading ?? 'h2';     // yalnızca koddan gelir: 'h2' | 'h3'
$card_url     = url('news/' . (int) $n['id']);
?>
<article class="news-card h-100">
    <?php if (!empty($n['image_path'])): ?>
        <!-- Kartın tamamı tıklanabilir; linkin kendisi başlıkta (ekran okuyucu bir kez duysun) -->
        <img class="news-card-img" src="<?= e(upload_url('image', $n['image_path'])) ?>"
             alt="<?= e($n['title']) ?>" loading="lazy">
    <?php endif; ?>
    <div class="news-card-body">
        <p class="news-card-meta">
            <time datetime="<?= e($n['published_at']) ?>"><?= e(format_date($n['published_at'])) ?></time>
            <span class="news-source"><?= e($n['center_name'] ?? t('news.project')) ?></span>
        </p>
        <<?= $card_heading ?> class="news-card-title">
            <a href="<?= e($card_url) ?>"><?= e($n['title']) ?></a>
        </<?= $card_heading ?>>
        <p class="news-excerpt"><?= e(news_excerpt((string) $n['body_start'])) ?></p>
    </div>
</article>
