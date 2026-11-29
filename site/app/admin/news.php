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
// Bu sayfadaki tek POST işlemi silmedir; yine de yalnızca action=delete ile çalışır
// (ileride sayfaya başka bir form eklenirse yanlışlıkla silme olmasın).
if (is_post()) {
    csrf_check();
}
if (is_post() && post_str('action') === 'delete') {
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
    // Çeviriler veritabanında kendiliğinden silinir (ON DELETE CASCADE).
    // Güvenlik: merkez koşulu DELETE'te de tekrar edilir (yukarıdaki kontrole ek güvence)
    db()->prepare('DELETE FROM news WHERE id = ? AND (? IS NULL OR center_id = ?)')
        ->execute([$row['id'], $scope, $scope]);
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

$centers = $scope === null ? managed_centers() : [];

$where_values = [$scope, $scope, $filter_mode, $filter_mode, $filter_mode, $filter_id];

$stmt = db()->prepare('SELECT COUNT(*) FROM news n' . ADMIN_NEWS_WHERE);
$stmt->execute($where_values);
$total = (int) $stmt->fetchColumn();
$pages = max(1, (int) ceil($total / ADMIN_NEWS_PER_PAGE));
$page  = get_page_number($pages);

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
$items = fetch_page($stmt, $where_values, $page, ADMIN_NEWS_PER_PAGE);

$today = date('Y-m-d');

// Sayfa linkleri filtreyi korusun (templates/pagination.php)
$pager_path  = 'admin/news';
$pager_query = $filter_param !== '' ? ['center' => $filter_param] : [];

require __DIR__ . '/templates/top.php';
?>
<div class="admin-page-head">
    <h1 class="h3 mb-0"><?= e(at('news.title')) ?></h1>
    <a class="btn btn-accent btn-sm admin-btn-icon" href="<?= e(url('admin/news/new')) ?>"><?= admin_icon('plus') ?><?= e(at('news.new')) ?></a>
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
    <p class="admin-empty"><?= e(at('news.none')) ?></p>
<?php else: ?>
    <div class="table-responsive admin-table-wrap">
        <table class="table align-middle admin-table">
            <thead>
            <tr>
                <th scope="col"><?= e(at('news.col_title')) ?></th>
                <th scope="col" class="admin-col-center"><?= e(at('common.center')) ?></th>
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
                        <a class="admin-row-link" href="<?= e(url('admin/news/' . (int) $n['id'])) ?>"><?= e($label) ?></a>
                        <div class="small text-muted"><?= e($n['langs'] ?? '') ?></div>
                    </td>
                    <td class="admin-col-center"><?= e($n['center_id'] === null ? at('news.general') : ($n['center_name'] ?? '—')) ?></td>
                    <td class="text-nowrap"><?= e(admin_date($n['published_at'])) ?></td>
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
                                <input type="hidden" name="action" value="delete">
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

    <?php require __DIR__ . '/templates/pagination.php'; ?>
<?php endif; ?>
<?php require __DIR__ . '/templates/bottom.php';
