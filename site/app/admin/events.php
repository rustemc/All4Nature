<?php
// Etkinlik listesi (/admin/events). Admin tüm merkezlerin, merkez editörü yalnızca
// kendi merkezinin etkinliklerini görür. Varsayılan: yaklaşan ve devam eden etkinlikler
// (en yakın tarih üstte); "Past" seçilince geçmiş etkinlikler (en yeni üstte). 50'şerli sayfalanır.
// "Booked" sütunu: alınan yer / kontenjan; kontenjan dolunca "Full" rozeti.

$me     = require_login();
$title  = at('events.title');
$active = 'events';
$scope  = user_center_scope();                 // null = admin (tüm merkezler), sayı = editörün merkezi

const EVENTS_PER_PAGE = 50;

// --- Filtreler ---
$past        = ($_GET['when'] ?? '') === 'past';
$type_filter = get_int('type');
// Güvenlik: merkez filtresi yalnızca admin içindir; editör her zaman kendi merkezini görür
$center_filter = $scope === null ? get_int('center') : null;
$today       = date('Y-m-d');

// Filtre seçenekleri
$centers = $scope === null ? managed_centers() : [];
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
$page  = get_page_number($pages);

// Sıralama: yaklaşanlarda en yakın tarih üstte; geçmişte en yeni üstte
// (TO_DAYS tarihi gün sayısına çevirir; eksi işareti sırayı ters çevirir)
$stmt = db()->prepare(
    'SELECT e.id, e.center_id, e.start_date, e.end_date, e.start_time, e.capacity, e.booking_open,
            e.booking_from, e.booking_until, e.status, en.title, tt.name AS type_name, ct.name AS center_name '
    . EVENTS_LIST_WHERE .
    ' ORDER BY CASE WHEN ? = 1 THEN -TO_DAYS(e.start_date) ELSE TO_DAYS(e.start_date) END, e.start_time, e.id
      LIMIT ? OFFSET ?'
);
// Son "?" sıralama içindir (geçmiş mi?); ardından LIMIT ve OFFSET gelir
$events = fetch_page($stmt, array_merge($where_params, [$past ? 1 : 0]), $page, EVENTS_PER_PAGE);

// Her etkinlikte alınmış yer sayısı (iptal edilmemiş başvurulardaki katılımcı toplamı)
foreach ($events as $k => $ev) {
    $events[$k]['seats_taken'] = event_seats_taken((int) $ev['id']);
}

// Sayfa linkleri seçili filtreleri korusun (templates/pagination.php)
$pager_path  = 'admin/events';
$pager_query = array_filter([
    'when'   => $past ? 'past' : null,
    'center' => $center_filter,
    'type'   => $type_filter,
]);

$status_badge = ['scheduled' => 'text-bg-primary', 'completed' => 'text-bg-secondary', 'cancelled' => 'text-bg-danger'];

require __DIR__ . '/templates/top.php';
?>
<div class="admin-page-head">
    <h1 class="h3 mb-0"><?= e(at('events.title')) ?></h1>
    <a class="btn btn-accent btn-sm admin-btn-icon" href="<?= e(url('admin/events/new')) ?>"><?= admin_icon('plus') ?><?= e(at('events.new')) ?></a>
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
    <p class="admin-empty"><?= e(at('events.none')) ?></p>
<?php else: ?>
    <div class="table-responsive admin-table-wrap">
        <table class="table align-middle admin-table admin-table-events">
            <thead>
            <tr>
                <th scope="col"><?= e(at('events.dates')) ?></th>
                <th scope="col"><?= e(at('events.event')) ?></th>
                <?php if ($scope === null): ?>
                    <th scope="col" class="admin-col-center"><?= e(at('events.center')) ?></th>
                <?php endif; ?>
                <th scope="col"><?= e(at('events.booked')) ?></th>
                <th scope="col"><?= e(at('events.booking')) ?></th>
                <th scope="col"><?= e(at('events.status')) ?></th>
                <th scope="col"><span class="visually-hidden"><?= e(at('common.edit')) ?></span></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($events as $ev): ?>
                <tr>
                    <td class="text-nowrap small">
                        <?= e(admin_date($ev['start_date'])) ?>
                        <?php if ($ev['end_date'] !== $ev['start_date']): ?>
                            <br>&ndash; <?= e(admin_date($ev['end_date'])) ?>
                        <?php endif; ?>
                        <?php if ($ev['start_time'] !== null): ?>
                            <div class="text-muted"><?= e(format_time($ev['start_time'])) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <!-- Başlığın kendisi de düzenleme linki: telefonda tablo kaydırmadan açılabilsin -->
                        <a class="admin-row-link" href="<?= e(url('admin/events/' . (int) $ev['id'])) ?>"><?= e($ev['title']) ?></a>
                        <div class="small text-muted"><?= e($ev['type_name']) ?></div>
                    </td>
                    <?php if ($scope === null): ?>
                        <td class="small admin-col-center"><?= e($ev['center_name']) ?></td>
                    <?php endif; ?>
                    <td class="text-nowrap">
                        <?php if ($ev['capacity'] === null): ?>
                            <?= (int) $ev['seats_taken'] ?> <span class="small text-muted">(<?= e(at('events.unlimited')) ?>)</span>
                        <?php else: ?>
                            <?= e(at('events.booked_of', ['n' => (int) $ev['seats_taken'], 'capacity' => (int) $ev['capacity']])) ?>
                            <?php if (event_seats_left($ev) === 0): ?>
                                <span class="badge text-bg-danger"><?= e(at('events.full')) ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td class="small">
                        <?php if ($ev['booking_open']): ?>
                            <span class="badge text-bg-success"><?= e(at('events.booking_open_badge')) ?></span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary"><?= e(at('events.booking_closed_badge')) ?></span>
                        <?php endif; ?>
                        <?php if ($ev['booking_from'] !== null): ?>
                            <div class="text-muted"><?= e(at('events.window_from', ['date' => admin_date($ev['booking_from'])])) ?></div>
                        <?php endif; ?>
                        <?php if ($ev['booking_until'] !== null): ?>
                            <div class="text-muted"><?= e(at('events.window_until', ['date' => admin_date($ev['booking_until'])])) ?></div>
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

    <?php require __DIR__ . '/templates/pagination.php'; ?>
<?php endif; ?>
<?php require __DIR__ . '/templates/bottom.php';
