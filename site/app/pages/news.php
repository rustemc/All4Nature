<?php
// Haberler (duyurular) listesi: /news. En yeni haber en üstte, sayfa başına 9 haber.
// ?center=mtirala ile yalnızca bir merkezin haberleri, ?page=2 ile sonraki sayfa.
// Haberler yönetim panelinden girilir (bkz. app/admin/news_form.php).


$page_title = t('news.title');
$active_nav = 'news';
$centers    = get_centers();

// Merkez filtresi: yalnızca listede olan (aktif) bir merkezin kısa adı kabul edilir;
// başka her şey yok sayılır ve tüm haberler gösterilir.
$filter = null;
$slug   = $_GET['center'] ?? '';
if (is_string($slug) && $slug !== '' && preg_match('/^[a-z0-9-]{1,60}$/', $slug)) {
    $filter = get_center_by_slug($slug);
}
$filter_id = $filter ? (int) $filter['id'] : null;

// Sayfa numarası: yalnızca rakam; geçersizse 1, son sayfadan büyükse son sayfa
$total = count_public_news($filter_id);
$pages = max(1, (int) ceil($total / NEWS_PER_PAGE));
$page  = 1;
if (isset($_GET['page']) && is_string($_GET['page']) && preg_match('/^\d{1,5}$/', $_GET['page'])) {
    $page = min(max(1, (int) $_GET['page']), $pages);
}
$items = get_public_news($filter_id, NEWS_PER_PAGE, ($page - 1) * NEWS_PER_PAGE);

// Sayfa linki: merkez filtresi korunur
function news_page_url(int $page, ?array $filter): string
{
    $query = [];
    if ($filter) {
        $query['center'] = $filter['slug'];
    }
    if ($page > 1) {
        $query['page'] = $page;
    }
    return url('news') . ($query ? '?' . http_build_query($query) : '');
}

require APP_DIR . '/templates/header.php';
?>
<section class="page-head">
    <div class="container">
        <h1><?= e(t('news.title')) ?></h1>
        <p class="lead"><?= e(t('news.intro')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <!-- Merkez filtresi: düz linkler (JavaScript gerekmez) -->
        <nav class="news-filter" aria-label="<?= e(t('news.filter_label')) ?>">
            <a href="<?= e(url('news')) ?>" class="<?= $filter ? '' : 'active' ?>"<?= $filter ? '' : ' aria-current="page"' ?>>
                <?= e(t('news.filter_all')) ?>
            </a>
            <?php foreach ($centers as $c): ?>
                <?php $is_current = $filter && (int) $filter['id'] === (int) $c['id']; ?>
                <a href="<?= e(url('news') . '?center=' . rawurlencode($c['slug'])) ?>"
                   class="<?= $is_current ? 'active' : '' ?>"<?= $is_current ? ' aria-current="page"' : '' ?>>
                    <?= e($c['name']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if (!$items): ?>
            <p class="news-empty"><?= e(t('news.none')) ?></p>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($items as $n): ?>
                    <div class="col-md-6 col-lg-4">
                        <?php $card_heading = 'h2'; require APP_DIR . '/templates/news_card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($pages > 1): ?>
                <nav class="news-pager" aria-label="<?= e(t('news.pages_label')) ?>">
                    <?php if ($page > 1): ?>
                        <a class="btn btn-ghost btn-sm" href="<?= e(news_page_url($page - 1, $filter)) ?>" rel="prev">
                            <?= e(t('news.newer')) ?>
                        </a>
                    <?php endif; ?>
                    <span class="news-pager-info"><?= e(t('news.page_of', ['page' => $page, 'pages' => $pages])) ?></span>
                    <?php if ($page < $pages): ?>
                        <a class="btn btn-ghost btn-sm" href="<?= e(news_page_url($page + 1, $filter)) ?>" rel="next">
                            <?= e(t('news.older')) ?>
                        </a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
