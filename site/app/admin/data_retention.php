<?php
// Kişisel veri saklama sayfası (/admin/data-retention). Yalnızca site yöneticisi (Lead Partner,
// veri sorumlusu) görür. Silinmeyi bekleyen başvuru sayısı (deneme hesabı), "Şimdi sil" düğmesi,
// son otomatik silme zamanı, silme kayıtları (purge_log) ve silinen başvuruların anonim sayıları.
$me     = require_admin();       // Güvenlik: merkez editörü bu sayfayı açamaz
$title  = at('retention.title');
$active = 'retention';

// --- "Şimdi sil" (POST + CSRF) -----------------------------------------------
if (is_post()) {
    csrf_check();                  // Güvenlik: başka bir site bu düğmeye gizlice bastıramaz
    if (post_str('action') === 'purge') {
        try {
            $r = purge_run(false, $me['username']);
            flash('success', at('retention.done', ['n' => $r['deleted'], 'a' => $r['archived']]));
        } catch (Throwable $ex) {
            // Güvenlik: teknik ayrıntı ekrana değil log'a
            app_log('ERROR', 'Purge from panel failed: ' . $ex->getMessage());
            flash('danger', at('retention.failed'));
        }
    }
    redirect('admin/data-retention');
}

// --- Deneme hesabı: şimdi çalışsa ne silinirdi? (hiçbir şey silinmez) ---------
$preview = purge_run(true, $me['username']);
$center_names = [];
foreach (managed_centers() as $c) {
    $center_names[(int) $c['id']] = $c['name'];
}
$last_run = purge_last_run();
$archive_count = purge_archive_count();

// --- Silme kayıtları (en yeni 50) ---------------------------------------------
$logs = db()->query('SELECT run_at, run_by, deleted_count, rule FROM purge_log ORDER BY run_at DESC, id DESC LIMIT 50')->fetchAll();

// --- Anonim sayılar: yıl + merkez + tür ve yıl + ülke --------------------------
$stats = db()->query(
    "SELECT LEFT(s.month, 4) AS year, ct.name AS center_name, s.booking_type,
            SUM(s.bookings) AS bookings, SUM(s.participants) AS participants,
            SUM(s.confirmed) AS confirmed, SUM(s.cancelled) AS cancelled
       FROM booking_stats s
       JOIN center_translations ct ON ct.center_id = s.center_id AND ct.lang = 'en'
   GROUP BY year, s.center_id, ct.name, s.booking_type
   ORDER BY year DESC, ct.name, s.booking_type"
)->fetchAll();
$by_country = db()->query(
    'SELECT LEFT(month, 4) AS year, country, SUM(bookings) AS bookings, SUM(participants) AS participants
       FROM booking_stats
   GROUP BY year, country
   ORDER BY year DESC, bookings DESC, country'
)->fetchAll();

require __DIR__ . '/templates/top.php';
?>
<div class="admin-page-head">
    <h1 class="h3 mb-0"><?= e(at('retention.title')) ?></h1>
</div>
<p class="text-muted"><?= e(at('retention.intro', ['days' => $preview['keep_days'], 'until' => admin_date($preview['archive_until'])])) ?></p>

<?php if (purge_overdue()): ?>
    <div class="alert alert-warning" role="status"><?= e(at('retention.overdue')) ?></div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <section class="col-lg-6" aria-labelledby="ret-now">
        <div class="admin-card h-100">
            <h2 class="h5" id="ret-now"><?= e(at('retention.waiting_title')) ?></h2>
            <p class="mb-2"><?= e(at('retention.waiting', ['n' => $preview['total'], 'date' => admin_date($preview['cutoff'])])) ?></p>
            <?php if ($preview['by_center']): ?>
                <ul class="small mb-3">
                    <?php foreach ($preview['by_center'] as $center_id => $n): ?>
                        <li><?= e($center_names[$center_id] ?? ('#' . $center_id)) ?>: <?= (int) $n ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if ($preview['total'] > 0): ?>
            <ul class="small mb-2">
                <li><?= e(at('retention.will_delete', ['n' => $preview['deleted']])) ?></li>
                <li><?= e(at('retention.will_archive', ['n' => $preview['archived']])) ?></li>
            </ul>
            <?php endif; ?>
            <?php if ($preview['total'] > 0 || $preview['archive_deleted'] > 0): ?>
            <form method="post" action="<?= e(url('admin/data-retention')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="purge">
                <button type="submit" class="btn btn-danger btn-sm"
                        data-confirm="<?= e(at('retention.confirm', ['n' => $preview['deleted'], 'a' => $preview['archived']])) ?>"><?= e(at('retention.run')) ?></button>
            </form>
            <?php endif; ?>
            <p class="small text-muted mt-2 mb-0"><?= e(at('retention.run_help')) ?></p>
        </div>
    </section>
    <section class="col-lg-6" aria-labelledby="ret-auto">
        <div class="admin-card h-100">
            <h2 class="h5" id="ret-auto"><?= e(at('retention.auto_title')) ?></h2>
            <p class="mb-2"><?= e(at('retention.last_run')) ?>
                <strong><?= e($last_run !== null ? admin_datetime($last_run) : at('common.never')) ?></strong></p>
            <p class="small text-muted"><?= e(at('retention.auto_help')) ?></p>
            <h3 class="h6 mt-3"><?= e(at('retention.archive_title')) ?></h3>
            <p class="small mb-0"><?= e(at('retention.archive_text', ['n' => $archive_count, 'until' => admin_date($preview['archive_until'])])) ?>
                <a href="<?= e(url('admin/bookings?status=processed&when=past')) ?>"><?= e(at('retention.archive_link')) ?></a></p>
        </div>
    </section>
</div>

<section class="mb-4" aria-labelledby="ret-stats">
    <h2 class="h5" id="ret-stats"><?= e(at('retention.stats_title')) ?></h2>
    <p class="small text-muted"><?= e(at('retention.stats_help')) ?></p>
    <?php if (!$stats): ?>
        <p class="admin-empty"><?= e(at('retention.stats_none')) ?></p>
    <?php else: ?>
        <div class="table-responsive admin-table-wrap mb-3">
            <table class="table align-middle admin-table">
                <thead>
                <tr>
                    <th scope="col"><?= e(at('retention.col_year')) ?></th>
                    <th scope="col"><?= e(at('common.center')) ?></th>
                    <th scope="col"><?= e(at('bookings.col_type')) ?></th>
                    <th scope="col" class="text-end"><?= e(at('retention.col_bookings')) ?></th>
                    <th scope="col" class="text-end"><?= e(at('retention.col_participants')) ?></th>
                    <th scope="col" class="text-end"><?= e(at('bookings.status_processed')) ?></th>
                    <th scope="col" class="text-end"><?= e(at('bookings.status_cancelled')) ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($stats as $s): ?>
                    <tr>
                        <td><?= e($s['year']) ?></td>
                        <td><?= e($s['center_name']) ?></td>
                        <td><?= e(at($s['booking_type'] === 'visit' ? 'bookings.type_visit' : 'bookings.type_event')) ?></td>
                        <td class="text-end"><?= (int) $s['bookings'] ?></td>
                        <td class="text-end"><?= (int) $s['participants'] ?></td>
                        <td class="text-end"><?= (int) $s['confirmed'] ?></td>
                        <td class="text-end"><?= (int) $s['cancelled'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="table-responsive admin-table-wrap">
            <table class="table align-middle admin-table">
                <thead>
                <tr>
                    <th scope="col"><?= e(at('retention.col_year')) ?></th>
                    <th scope="col"><?= e(at('retention.col_country')) ?></th>
                    <th scope="col" class="text-end"><?= e(at('retention.col_bookings')) ?></th>
                    <th scope="col" class="text-end"><?= e(at('retention.col_participants')) ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($by_country as $s): ?>
                    <tr>
                        <td><?= e($s['year']) ?></td>
                        <td><?= e($s['country']) ?></td>
                        <td class="text-end"><?= (int) $s['bookings'] ?></td>
                        <td class="text-end"><?= (int) $s['participants'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section aria-labelledby="ret-log">
    <h2 class="h5" id="ret-log"><?= e(at('retention.log_title')) ?></h2>
    <p class="small text-muted"><?= e(at('retention.log_help')) ?></p>
    <?php if (!$logs): ?>
        <p class="admin-empty"><?= e(at('retention.log_none')) ?></p>
    <?php else: ?>
        <div class="table-responsive admin-table-wrap">
            <table class="table align-middle admin-table">
                <thead>
                <tr>
                    <th scope="col"><?= e(at('retention.col_when')) ?></th>
                    <th scope="col"><?= e(at('retention.col_by')) ?></th>
                    <th scope="col" class="text-end"><?= e(at('retention.col_deleted')) ?></th>
                    <th scope="col"><?= e(at('retention.col_rule')) ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($logs as $l): ?>
                    <tr>
                        <td><?= e(admin_datetime($l['run_at'])) ?></td>
                        <td><?= e($l['run_by']) ?></td>
                        <td class="text-end"><?= (int) $l['deleted_count'] ?></td>
                        <td class="small"><?= e($l['rule']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/templates/bottom.php';
