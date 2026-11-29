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

// Sayfa numarası (?page=2): get_page_number() (lib/admin.php) yalnızca pozitif tam sayı
// kabul eder; geçersizse 1, son sayfadan büyükse son sayfa döner.
$total       = count_public_news($filter_id);
$page_count  = max(1, (int) ceil($total / NEWS_PER_PAGE));
$page_number = get_page_number($page_count);
$items       = get_public_news($filter_id, NEWS_PER_PAGE, ($page_number - 1) * NEWS_PER_PAGE);

// Sayfa linki: merkez filtresi korunur
function news_page_url(int $page_number, ?array $filter): string
{
    $query = [];
    if ($filter) {
        $query['center'] = $filter['slug'];
    }
    if ($page_number > 1) {
        $query['page'] = $page_number;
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

            <?php if ($page_count > 1): ?>
                <nav class="news-pager" aria-label="<?= e(t('news.pages_label')) ?>">
                    <?php if ($page_number > 1): ?>
                        <a class="btn btn-ghost btn-sm" href="<?= e(news_page_url($page_number - 1, $filter)) ?>" rel="prev">
                            <?= e(t('pagination.prev')) ?>
                        </a>
                    <?php endif; ?>
                    <span class="news-pager-info"><?= e(t('pagination.page_of', ['page' => $page_number, 'pages' => $page_count])) ?></span>
                    <?php if ($page_number < $page_count): ?>
                        <a class="btn btn-ghost btn-sm" href="<?= e(news_page_url($page_number + 1, $filter)) ?>" rel="next">
                            <?= e(t('pagination.next')) ?>
                        </a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
