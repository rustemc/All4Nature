<?php
// Haber (duyuru) listesi: /admin/news. En yeni haber en üstte, sayfa başına 20 haber.
// Admin tüm haberleri görür ve merkeze göre süzebilir; merkez editörü yalnızca
// kendi merkezinin haberlerini görür (genel proje haberleri yalnızca admin içindir).
// Silme de bu sayfadan yapılır (POST + CSRF); haberin görseli diskten de silinir.

$me     = require_login();
$title  = at('news.title');
$active = 'news';
$scope  = user_center_scope();            // null = admin (tüm merkezler), sayı = editörün merkezi

const ADMIN_NEWS_PER_PAGE = 20;

// Liste ve sayım sorgularının ortak WHERE kısmı: 1) merkez kapsamı (editör), 2) admin filtresi.
// Değerler hep ? ile gönderilir; SQL metnine hiçbir değişken eklenmez.
const ADMIN_NEWS_WHERE = '
     WHERE (? IS NULL OR n.center_id = ?)
       AND (? = \'all\'
            OR (? = \'general\' AND n.center_id IS NULL)
            OR (? = \'center\' AND n.center_id = ?))
';

// --- Silme ---------------------------------------------------------------
if (is_post()) {
    csrf_check();
    // Güvenlik (merkez kapsamı): editör yalnızca kendi merkezinin haberini bulabilir.
    // Başka merkezin veya genel bir haberin numarası gönderilirse "bulunamadı" (404)
    // denir; böylece o kaydın var olup olmadığı bile belli olmaz.
    $stmt = db()->prepare('SELECT id, image_path FROM news WHERE id = ? AND (? IS NULL OR center_id = ?)');
    $stmt->execute([post_int('delete_id') ?? 0, $scope, $scope]);
    $row = $stmt->fetch();
    if (!$row) {
        render_admin('not_found');
        exit;
    }
    // Çeviriler veritabanında kendiliğinden silinir (ON DELETE CASCADE)
    db()->prepare('DELETE FROM news WHERE id = ?')->execute([$row['id']]);
    delete_upload('image', $row['image_path']);
    flash('success', at('news.deleted'));
    redirect('admin/news');
}

// --- Filtre (yalnızca admin): all = hepsi, general = genel haberler, center = tek merkez ---
$filter_mode = 'all';
$filter_id   = 0;
$filter_raw  = $_GET['center'] ?? '';
if ($scope === null && is_string($filter_raw)) {
    if ($filter_raw === 'general') {
        $filter_mode = 'general';
    } elseif (preg_match('/^\d{1,9}$/', $filter_raw)) {
        $filter_mode = 'center';
        $filter_id   = (int) $filter_raw;
    }
}
// Sayfa linklerinde tekrar kullanılacak, doğrulanmış filtre değeri
$filter_param = $filter_mode === 'general' ? 'general' : ($filter_mode === 'center' ? (string) $filter_id : '');

$centers = [];
if ($scope === null) {
    $centers = db()->query(
        "SELECT c.id, ct.name FROM centers c
           JOIN center_translations ct ON ct.center_id = c.id AND ct.lang = 'en'
          ORDER BY c.sort_order, c.id"
    )->fetchAll();
}

$where_values = [$scope, $scope, $filter_mode, $filter_mode, $filter_mode, $filter_id];

$stmt = db()->prepare('SELECT COUNT(*) FROM news n' . ADMIN_NEWS_WHERE);
$stmt->execute($where_values);
$total = (int) $stmt->fetchColumn();
$pages = max(1, (int) ceil($total / ADMIN_NEWS_PER_PAGE));
$page  = 1;
if (isset($_GET['page']) && is_string($_GET['page']) && preg_match('/^\d{1,5}$/', $_GET['page'])) {
    $page = min(max(1, (int) $_GET['page']), $pages);
}

$stmt = db()->prepare(
    "SELECT n.id, n.center_id, n.published_at, n.is_published, en.title, ct.name AS center_name,
            (SELECT GROUP_CONCAT(UPPER(t.lang) ORDER BY t.lang SEPARATOR ', ')
               FROM news_translations t WHERE t.news_id = n.id) AS langs
       FROM news n
  LEFT JOIN news_translations en ON en.news_id = n.id AND en.lang = 'en'
  LEFT JOIN center_translations ct ON ct.center_id = n.center_id AND ct.lang = 'en'"
    . ADMIN_NEWS_WHERE .
    ' ORDER BY n.published_at DESC, n.id DESC
      LIMIT ? OFFSET ?'
);
$i = 1;
foreach ($where_values as $value) {
    $stmt->bindValue($i++, $value, $value === null ? PDO::PARAM_NULL : (is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR));
}
// LIMIT/OFFSET sayı olarak bağlanmalı (metin olarak bağlanırsa MySQL hata verir)
$stmt->bindValue($i++, ADMIN_NEWS_PER_PAGE, PDO::PARAM_INT);
$stmt->bindValue($i, ($page - 1) * ADMIN_NEWS_PER_PAGE, PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll();

$today = date('Y-m-d');

// Sayfa linki: filtre korunur
function admin_news_page_url(int $page, string $filter_param): string
{
    $query = ['page' => $page];
    if ($filter_param !== '') {
        $query['center'] = $filter_param;
    }
    return url('admin/news') . '?' . http_build_query($query);
}

require __DIR__ . '/templates/top.php';
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <h1 class="h3 mb-0"><?= e(at('news.title')) ?></h1>
    <a class="btn btn-accent btn-sm" href="<?= e(url('admin/news/new')) ?>"><?= e(at('news.new')) ?></a>
</div>

<?php if ($scope === null): ?>
    <form method="get" action="<?= e(url('admin/news')) ?>" class="d-flex flex-wrap align-items-end gap-2 mb-3">
        <div>
            <label class="form-label small mb-1" for="filter-center"><?= e(at('common.center')) ?></label>
            <select class="form-select form-select-sm" id="filter-center" name="center">
                <option value=""><?= e(at('news.filter_all')) ?></option>
                <option value="general"<?= $filter_mode === 'general' ? ' selected' : '' ?>><?= e(at('news.general')) ?></option>
                <?php foreach ($centers as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"<?= $filter_mode === 'center' && $filter_id === (int) $c['id'] ? ' selected' : '' ?>>
                        <?= e($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-outline-secondary btn-sm"><?= e(at('common.filter')) ?></button>
    </form>
<?php endif; ?>

<?php if (!$items): ?>
    <p><?= e(at('news.none')) ?></p>
<?php else: ?>
    <div class="table-responsive admin-table-wrap">
        <table class="table align-middle admin-table">
            <thead>
            <tr>
                <th scope="col"><?= e(at('news.col_title')) ?></th>
                <th scope="col"><?= e(at('common.center')) ?></th>
                <th scope="col"><?= e(at('news.col_date')) ?></th>
                <th scope="col"><?= e(at('news.col_status')) ?></th>
                <th scope="col"><span class="visually-hidden"><?= e(at('common.actions')) ?></span></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $n): ?>
                <?php $label = $n['title'] ?? at('news.no_translation'); ?>
                <tr>
                    <td>
                        <a href="<?= e(url('admin/news/' . (int) $n['id'])) ?>"><strong><?= e($label) ?></strong></a>
                        <div class="small text-muted"><?= e($n['langs'] ?? '') ?></div>
                    </td>
                    <td><?= e($n['center_id'] === null ? at('news.general') : ($n['center_name'] ?? '—')) ?></td>
                    <td class="text-nowrap"><?= e($n['published_at']) ?></td>
                    <td>
                        <?php if (!$n['is_published']): ?>
                            <span class="badge text-bg-secondary"><?= e(at('common.draft')) ?></span>
                        <?php elseif ($n['published_at'] > $today): ?>
                            <span class="badge text-bg-info"><?= e(at('news.scheduled')) ?></span>
                        <?php else: ?>
                            <span class="badge text-bg-success"><?= e(at('common.published')) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-2">
                            <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('admin/news/' . (int) $n['id'])) ?>"
                               aria-label="<?= e(at('common.edit') . ': ' . $label) ?>"><?= e(at('common.edit')) ?></a>
                            <!-- Silme yalnızca POST + CSRF ile; tarayıcı önce onay sorar (admin.js) -->
                            <form method="post" action="<?= e(url('admin/news')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="delete_id" value="<?= (int) $n['id'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm"
                                        data-confirm="<?= e(at('common.confirm_delete')) ?>"
                                        aria-label="<?= e(at('common.delete') . ': ' . $label) ?>"><?= e(at('common.delete')) ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <nav class="d-flex align-items-center gap-3 mt-3" aria-label="<?= e(at('news.title')) ?>">
            <?php if ($page > 1): ?>
                <a class="btn btn-outline-secondary btn-sm" href="<?= e(admin_news_page_url($page - 1, $filter_param)) ?>"><?= e(at('news.prev')) ?></a>
            <?php endif; ?>
            <span class="small text-muted"><?= e(at('news.page_of', ['page' => $page, 'pages' => $pages])) ?></span>
            <?php if ($page < $pages): ?>
                <a class="btn btn-outline-secondary btn-sm" href="<?= e(admin_news_page_url($page + 1, $filter_param)) ?>"><?= e(at('news.next')) ?></a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/templates/bottom.php';
