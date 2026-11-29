<?php
// Panelin ilk sayfası (pano): kısa sayılar (yeni başvurular, bu ayki etkinlikler,
// yayındaki haberler, materyaller), site ziyaretçi sayısı, yaklaşan 5 etkinlik ve önümüzdeki 30 gündeki kapalı günler.
// Admin tüm merkezleri, merkez editörü yalnızca kendi merkezini görür.
$me     = require_login();
$title  = at('dashboard.title');
$active = 'dashboard';
$scope  = user_center_scope();            // null = admin (tüm merkezler), sayı = editörün merkezi
$today  = date('Y-m-d');

// "(? IS NULL OR center_id = ?)": admin için koşul yok sayılır; editörde yalnızca kendi merkezi.
// Güvenlik: bu kapsam her sorguda sunucuda uygulanır.

// --- Sayılar ---
// Yeni (henüz açılmamış) başvurular
$new_bookings = booking_new_count();

// Bu ay yapılan etkinlikler (ay içinde başlayan veya süren; iptal edilenler hariç)
$month_start = date('Y-m-01');
$month_end   = date('Y-m-t');             // t = ayın son günü
$stmt = db()->prepare(
    "SELECT COUNT(*) FROM events
      WHERE status <> 'cancelled' AND start_date <= ? AND end_date >= ?
        AND (? IS NULL OR center_id = ?)"
);
$stmt->execute([$month_end, $month_start, $scope, $scope]);
$events_this_month = (int) $stmt->fetchColumn();

// Sitede görünen haberler (yayında ve tarihi gelmiş)
$stmt = db()->prepare(
    'SELECT COUNT(*) FROM news WHERE is_published = 1 AND published_at <= ? AND (? IS NULL OR center_id = ?)'
);
$stmt->execute([$today, $scope, $scope]);
$news_published = (int) $stmt->fetchColumn();

// Materyaller (Resources), yayında olsun olmasın
$stmt = db()->prepare('SELECT COUNT(*) FROM resources WHERE ? IS NULL OR center_id = ?');
$stmt->execute([$scope, $scope]);
$resources_count = (int) $stmt->fetchColumn();

// --- Yaklaşan 5 etkinlik (bitmemiş, iptal edilmemiş; en yakın tarih üstte) ---
$stmt = db()->prepare(
    "SELECT e.id, e.start_date, e.end_date, e.start_time, e.capacity, en.title, ct.name AS center_name
       FROM events e
       JOIN event_translations en  ON en.event_id = e.id AND en.lang = 'en'
       JOIN center_translations ct ON ct.center_id = e.center_id AND ct.lang = 'en'
      WHERE e.end_date >= ? AND e.status <> 'cancelled' AND (? IS NULL OR e.center_id = ?)
   ORDER BY e.start_date, e.start_time, e.id
      LIMIT 5"
);
$stmt->execute([$today, $scope, $scope]);
$upcoming = $stmt->fetchAll();
foreach ($upcoming as $k => $ev) {
    $upcoming[$k]['seats_taken'] = event_seats_taken((int) $ev['id']);
}

// --- Önümüzdeki 30 gündeki kapalı günler ---
$stmt = db()->prepare(
    "SELECT cd.date_from, cd.date_to, cd.note, ce.name AS center_name
       FROM closed_days cd
       JOIN center_translations ce ON ce.center_id = cd.center_id AND ce.lang = 'en'
      WHERE cd.date_to >= ? AND cd.date_from <= ? AND (? IS NULL OR cd.center_id = ?)
   ORDER BY cd.date_from, cd.date_to"
);
$stmt->execute([$today, date('Y-m-d', strtotime('+30 days')), $scope, $scope]);
$closed = $stmt->fetchAll();

// --- Site ziyaretçileri (çerezsiz sayaç, bkz. lib/visitors.php). Kişisel veri yok, herkes görebilir.
// null = sayaç tablosu yok (veritabanı güncellemesi çalıştırılmamış)
$visitors = visitor_summary();

// Tarih aralığını kısa yazar: "5 Dec 2026" veya "5 Dec 2026 – 7 Dec 2026"
function dashboard_range(string $from, string $to): string
{
    return admin_date($from) . ($to !== $from ? ' – ' . admin_date($to) : '');
}

require __DIR__ . '/templates/top.php';
?>
<h1 class="h3 mb-4"><?= e(at('dashboard.welcome', ['name' => user_display_name($me)])) ?></h1>

<?php $missing_updates = $scope === null ? missing_db_updates() : []; ?>
<?php if ($missing_updates): ?>
    <!-- Yalnızca site yöneticisi görür: veritabanında çalıştırılmamış güncelleme dosyaları -->
    <div class="alert alert-warning" role="status">
        <p class="fw-bold mb-2"><?= e(at('dashboard.db_updates')) ?></p>
        <pre class="mb-0 small"><?php foreach ($missing_updates as $file): ?>mysql -u root all4nature &lt; database\updates\<?= e($file) ?>
<?php endforeach; ?></pre>
    </div>
<?php endif; ?>

<?php if ($scope === null && !$missing_updates && purge_overdue()): ?>
    <!-- Yalnızca site yöneticisi görür: periyodik silme 6 aydır (veya hiç) çalışmadı (KVKK) -->
    <div class="alert alert-warning" role="status">
        <?= e(at('retention.overdue')) ?>
        <a class="alert-link" href="<?= e(url('admin/data-retention')) ?>"><?= e(at('retention.open')) ?></a>
    </div>
<?php endif; ?>

<!-- Kısa sayılar: her kutu ilgili listeye gider -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <a class="admin-stat<?= $new_bookings > 0 ? ' admin-stat-alert' : '' ?>" href="<?= e(url('admin/bookings?status=new')) ?>">
            <span class="admin-stat-icon"><?= admin_icon('bookings') ?></span>
            <span class="admin-stat-number"><?= $new_bookings ?></span>
            <span class="admin-stat-label"><?= e(at('dashboard.new_bookings')) ?></span>
        </a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a class="admin-stat" href="<?= e(url('admin/events')) ?>">
            <span class="admin-stat-icon"><?= admin_icon('events') ?></span>
            <span class="admin-stat-number"><?= $events_this_month ?></span>
            <span class="admin-stat-label"><?= e(at('dashboard.events_month')) ?></span>
        </a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a class="admin-stat" href="<?= e(url('admin/news')) ?>">
            <span class="admin-stat-icon"><?= admin_icon('news') ?></span>
            <span class="admin-stat-number"><?= $news_published ?></span>
            <span class="admin-stat-label"><?= e(at('dashboard.news_published')) ?></span>
        </a>
    </div>
    <div class="col-sm-6 col-xl-3">
        <a class="admin-stat" href="<?= e(url('admin/resources')) ?>">
            <span class="admin-stat-icon"><?= admin_icon('resources') ?></span>
            <span class="admin-stat-number"><?= $resources_count ?></span>
            <span class="admin-stat-label"><?= e(at('dashboard.resources')) ?></span>
        </a>
    </div>
</div>

<?php if ($visitors !== null): ?>
    <!-- Sitenin kendi ziyaretçi sayacı (footer'daki "Total visitors" ile aynı kaynak) -->
    <section class="admin-card mb-4" aria-labelledby="dash-visitors">
        <h2 class="h6 mb-1" id="dash-visitors"><?= e(at('dashboard.visitors')) ?></h2>
        <p class="mb-1"><?= e(at('dashboard.visitors_line', [
            'today'  => format_count($visitors['today']),
            'last30' => format_count($visitors['last30']),
            'views'  => format_count($visitors['views30']),
            'total'  => format_count($visitors['total']),
        ])) ?></p>
        <p class="small text-muted mb-0"><?= e(at('dashboard.visitors_help')) ?></p>
    </section>
<?php endif; ?>

<div class="row g-4">
    <section class="col-xl-7" aria-labelledby="dash-events">
        <div class="admin-card h-100">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <h2 class="h5 mb-0" id="dash-events"><?= e(at('dashboard.upcoming_events')) ?></h2>
                <a class="btn btn-ghost btn-sm admin-btn-icon" href="<?= e(url('admin/events/new')) ?>"><?= admin_icon('plus') ?><?= e(at('events.new')) ?></a>
            </div>
            <?php if (!$upcoming): ?>
                <p class="mb-0 text-muted"><?= e(at('dashboard.no_events')) ?></p>
            <?php else: ?>
                <ul class="list-unstyled mb-2 admin-dash-list">
                    <?php foreach ($upcoming as $ev): ?>
                        <li>
                            <a class="admin-row-link" href="<?= e(url('admin/events/' . (int) $ev['id'])) ?>"><?= e($ev['title']) ?></a>
                            <div class="small text-muted">
                                <?= e(dashboard_range($ev['start_date'], $ev['end_date'])) ?>
                                <?= $ev['start_time'] !== null ? ' · ' . e(format_time($ev['start_time'])) : '' ?>
                                <?= $scope === null ? ' · ' . e($ev['center_name']) : '' ?>
                                · <?= e($ev['capacity'] === null
                                    ? at('dashboard.booked_n', ['n' => (int) $ev['seats_taken']])
                                    : at('events.booked_of', ['n' => (int) $ev['seats_taken'], 'capacity' => (int) $ev['capacity']])) ?>
                                <?php if ($ev['capacity'] !== null && (int) $ev['seats_taken'] >= (int) $ev['capacity']): ?>
                                    <span class="badge text-bg-danger"><?= e(at('events.full')) ?></span>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a class="btn btn-ghost btn-sm admin-btn-icon mt-2" href="<?= e(url('admin/events')) ?>"><?= e(at('dashboard.all_events')) ?><?= admin_icon('arrow') ?></a>
            <?php endif; ?>
        </div>
    </section>

    <section class="col-xl-5" aria-labelledby="dash-closed">
        <div class="admin-card h-100">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <h2 class="h5 mb-0" id="dash-closed"><?= e(at('dashboard.closed_soon')) ?></h2>
                <a class="btn btn-ghost btn-sm admin-btn-icon" href="<?= e(url('admin/closed-days')) ?>"><?= admin_icon('plus') ?><?= e(at('closed.add')) ?></a>
            </div>
            <?php if (!$closed): ?>
                <p class="mb-0 text-muted"><?= e(at('dashboard.no_closed')) ?></p>
            <?php else: ?>
                <ul class="list-unstyled mb-0 admin-dash-list">
                    <?php foreach ($closed as $c): ?>
                        <li>
                            <strong><?= e(dashboard_range($c['date_from'], $c['date_to'])) ?></strong>
                            <div class="small text-muted">
                                <?= $scope === null ? e($c['center_name']) : '' ?>
                                <?= $scope === null && $c['note'] ? ' · ' : '' ?>
                                <?= e($c['note'] ?? '') ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>
</div>
<?php require __DIR__ . '/templates/bottom.php';
