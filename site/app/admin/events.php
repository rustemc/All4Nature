<?php
// Etkinlik listesi (/admin/events). Admin tüm merkezlerin, merkez editörü yalnızca
// kendi merkezinin etkinliklerini görür. Varsayılan: yaklaşan ve devam eden etkinlikler
// (en yakın tarih üstte); "Past" seçilince geçmiş etkinlikler (en yeni üstte). 50'şerli sayfalanır.

$me     = require_login();
$title  = at('events.title');
$active = 'events';
$scope  = user_center_scope();                 // null = admin (tüm merkezler), sayı = editörün merkezi

const EVENTS_PER_PAGE = 50;

// Adresteki (?center=3 gibi) pozitif tam sayıyı okur; yoksa veya geçersizse null
function events_get_int(string $name): ?int
{
    $v = $_GET[$name] ?? '';
    return (is_string($v) && preg_match('/^[1-9]\d{0,8}$/', $v)) ? (int) $v : null;
}

// Panelde tarih gösterimi: "5 Dec 2026" (panel yalnızca İngilizce olduğu için PHP'nin
// İngilizce kısa ay adları kullanılır)
function events_admin_date(?string $ymd): string
{
    return $ymd ? date('j M Y', strtotime($ymd)) : '';
}

// --- Filtreler ---
$past        = ($_GET['when'] ?? '') === 'past';
$type_filter = events_get_int('type');
// Güvenlik: merkez filtresi yalnızca admin içindir; editör her zaman kendi merkezini görür
$center_filter = $scope === null ? events_get_int('center') : null;
$page        = events_get_int('page') ?? 1;
$today       = date('Y-m-d');

// Filtre seçenekleri
$centers = [];
if ($scope === null) {
    $centers = db()->query(
        "SELECT c.id, ct.name FROM centers c
           JOIN center_translations ct ON ct.center_id = c.id AND ct.lang = 'en'
          ORDER BY c.sort_order, c.id"
    )->fetchAll();
}
$types = db()->query(
    "SELECT t.id, tt.name FROM event_types t
       JOIN event_type_translations tt ON tt.event_type_id = t.id AND tt.lang = 'en'
      ORDER BY t.sort_order, t.id"
)->fetchAll();

// Liste ve sayım aynı koşulları kullanır. Koşullar sabit metindir; değerler "?" ile gider.
// "(? IS NULL OR x = ?)" kalıbı: filtre seçilmemişse (null) o koşul yok sayılır.
// Yaklaşan = bitiş tarihi bugün veya sonra (başlamış ama bitmemiş etkinlik de görünür).
const EVENTS_LIST_WHERE = '
      FROM events e
      JOIN event_translations en      ON en.event_id = e.id AND en.lang = \'en\'
      JOIN event_type_translations tt ON tt.event_type_id = e.event_type_id AND tt.lang = \'en\'
      JOIN center_translations ct     ON ct.center_id = e.center_id AND ct.lang = \'en\'
     WHERE (? IS NULL OR e.center_id = ?)
       AND (? IS NULL OR e.center_id = ?)
       AND (? IS NULL OR e.event_type_id = ?)
       AND ((? = 1 AND e.end_date < ?) OR (? = 0 AND e.end_date >= ?))
';
$where_params = [
    $scope, $scope,                            // Güvenlik: editör için kendi merkezi (admin için null = hepsi)
    $center_filter, $center_filter,
    $type_filter, $type_filter,
    $past ? 1 : 0, $today, $past ? 1 : 0, $today,
];

$stmt = db()->prepare('SELECT COUNT(*) ' . EVENTS_LIST_WHERE);
$stmt->execute($where_params);
$total = (int) $stmt->fetchColumn();
$pages = max(1, (int) ceil($total / EVENTS_PER_PAGE));
$page  = min($page, $pages);

// Sıralama: yaklaşanlarda en yakın tarih üstte; geçmişte en yeni üstte
// (TO_DAYS tarihi gün sayısına çevirir; eksi işareti sırayı ters çevirir)
$stmt = db()->prepare(
    'SELECT e.id, e.center_id, e.start_date, e.end_date, e.start_time, e.capacity, e.booking_open,
            e.booking_from, e.booking_until, e.status, en.title, tt.name AS type_name, ct.name AS center_name '
    . EVENTS_LIST_WHERE .
    ' ORDER BY CASE WHEN ? = 1 THEN -TO_DAYS(e.start_date) ELSE TO_DAYS(e.start_date) END, e.start_time, e.id
      LIMIT ? OFFSET ?'
);
$i = 1;
foreach ($where_params as $value) {
    $stmt->bindValue($i++, $value);
}
$stmt->bindValue($i++, $past ? 1 : 0, PDO::PARAM_INT);
$stmt->bindValue($i++, EVENTS_PER_PAGE, PDO::PARAM_INT);              // LIMIT/OFFSET tam sayı olarak bağlanır
$stmt->bindValue($i, ($page - 1) * EVENTS_PER_PAGE, PDO::PARAM_INT);
$stmt->execute();
$events = $stmt->fetchAll();

// Sayfa linkleri seçili filtreleri korusun
$filter_query = array_filter([
    'when'   => $past ? 'past' : null,
    'center' => $center_filter,
    'type'   => $type_filter,
]);
function events_page_url(array $filter_query, int $page): string
{
    return url('admin/events') . '?' . http_build_query($filter_query + ['page' => $page]);
}

$status_badge = ['scheduled' => 'text-bg-primary', 'completed' => 'text-bg-secondary', 'cancelled' => 'text-bg-danger'];

require __DIR__ . '/templates/top.php';
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <h1 class="h3 mb-0"><?= e(at('events.title')) ?></h1>
    <a class="btn btn-accent btn-sm" href="<?= e(url('admin/events/new')) ?>"><?= e(at('events.new')) ?></a>
</div>

<!-- Filtre formu GET ile gönderilir: yalnızca listeyi süzer, hiçbir şeyi değiştirmez -->
<form method="get" action="<?= e(url('admin/events')) ?>" class="admin-filters mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-sm-6 col-lg-3">
            <label class="form-label small" for="f-when"><?= e(at('events.when')) ?></label>
            <select class="form-select form-select-sm" id="f-when" name="when">
                <option value=""><?= e(at('events.upcoming')) ?></option>
                <option value="past"<?= $past ? ' selected' : '' ?>><?= e(at('events.past')) ?></option>
            </select>
        </div>
        <?php if ($scope === null): ?>
            <div class="col-sm-6 col-lg-3">
                <label class="form-label small" for="f-center"><?= e(at('events.center')) ?></label>
                <select class="form-select form-select-sm" id="f-center" name="center">
                    <option value=""><?= e(at('common.all_centers')) ?></option>
                    <?php foreach ($centers as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"<?= $center_filter === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="col-sm-6 col-lg-3">
            <label class="form-label small" for="f-type"><?= e(at('events.type')) ?></label>
            <select class="form-select form-select-sm" id="f-type" name="type">
                <option value=""><?= e(at('events.all_types')) ?></option>
                <?php foreach ($types as $t): ?>
                    <option value="<?= (int) $t['id'] ?>"<?= $type_filter === (int) $t['id'] ? ' selected' : '' ?>><?= e($t['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-lg-3">
            <button type="submit" class="btn btn-outline-secondary btn-sm"><?= e(at('common.filter')) ?></button>
        </div>
    </div>
</form>

<p class="small text-muted mb-2"><?= e(at('events.count', ['n' => $total])) ?></p>

<?php if (!$events): ?>
    <p><?= e(at('events.none')) ?></p>
<?php else: ?>
    <div class="table-responsive admin-table-wrap">
        <table class="table align-middle admin-table admin-table-events">
            <thead>
            <tr>
                <th scope="col"><?= e(at('events.dates')) ?></th>
                <th scope="col"><?= e(at('events.event')) ?></th>
                <?php if ($scope === null): ?>
                    <th scope="col"><?= e(at('events.center')) ?></th>
                <?php endif; ?>
                <th scope="col"><?= e(at('events.capacity')) ?></th>
                <th scope="col"><?= e(at('events.booking')) ?></th>
                <th scope="col"><?= e(at('events.status')) ?></th>
                <th scope="col"><span class="visually-hidden"><?= e(at('common.edit')) ?></span></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($events as $ev): ?>
                <tr>
                    <td class="text-nowrap small">
                        <?= e(events_admin_date($ev['start_date'])) ?>
                        <?php if ($ev['end_date'] !== $ev['start_date']): ?>
                            <br>&ndash; <?= e(events_admin_date($ev['end_date'])) ?>
                        <?php endif; ?>
                        <?php if ($ev['start_time'] !== null): ?>
                            <div class="text-muted"><?= e(substr($ev['start_time'], 0, 5)) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?= e($ev['title']) ?></strong>
                        <div class="small text-muted"><?= e($ev['type_name']) ?></div>
                    </td>
                    <?php if ($scope === null): ?>
                        <td class="small"><?= e($ev['center_name']) ?></td>
                    <?php endif; ?>
                    <td><?= $ev['capacity'] === null ? e(at('events.unlimited')) : (int) $ev['capacity'] ?></td>
                    <td class="small">
                        <?php if ($ev['booking_open']): ?>
                            <span class="badge text-bg-success"><?= e(at('events.booking_open_badge')) ?></span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary"><?= e(at('events.booking_closed_badge')) ?></span>
                        <?php endif; ?>
                        <?php if ($ev['booking_from'] !== null): ?>
                            <div class="text-muted"><?= e(at('events.window_from', ['date' => events_admin_date($ev['booking_from'])])) ?></div>
                        <?php endif; ?>
                        <?php if ($ev['booking_until'] !== null): ?>
                            <div class="text-muted"><?= e(at('events.window_until', ['date' => events_admin_date($ev['booking_until'])])) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?= e($status_badge[$ev['status']] ?? 'text-bg-light') ?>"><?= e(at('events.status_' . $ev['status'])) ?></span>
                    </td>
                    <td class="text-end">
                        <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('admin/events/' . (int) $ev['id'])) ?>"
                           aria-label="<?= e(at('common.edit') . ' ' . $ev['title']) ?>"><?= e(at('common.edit')) ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <nav class="mt-3 d-flex flex-wrap align-items-center gap-2" aria-label="<?= e(at('events.pagination')) ?>">
            <?php if ($page > 1): ?>
                <a class="btn btn-outline-secondary btn-sm" href="<?= e(events_page_url($filter_query, $page - 1)) ?>">&larr; <?= e(at('events.prev')) ?></a>
            <?php endif; ?>
            <span class="small text-muted"><?= e(at('events.page', ['page' => $page, 'pages' => $pages])) ?></span>
            <?php if ($page < $pages): ?>
                <a class="btn btn-outline-secondary btn-sm" href="<?= e(events_page_url($filter_query, $page + 1)) ?>"><?= e(at('events.next')) ?> &rarr;</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/templates/bottom.php';
