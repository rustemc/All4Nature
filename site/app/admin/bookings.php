<?php
// Başvurular (Applications) listesi: /admin/bookings. Etkinlik başvuruları ve ziyaret
// randevuları birlikte; en yeni başvuru en üstte, sayfa başına 25. Durum, tür, tarih ve
// (yalnızca admin) merkeze göre süzülür; ad/telefon/e-postada arama yapılır.
// Seçilen başvurular toplu olarak "Confirmed" yapılabilir veya silinebilir; filtrelenmiş
// liste CSV olarak indirilebilir. Durumu değişen başvurana e-posta gider. Editör yalnızca kendi merkezinin başvurularını görür.

$me      = require_login();
$title   = at('bookings.title');
$active  = 'bookings';
$scope   = user_center_scope();
$centers = managed_centers();
$filters = booking_admin_filters($centers);
$query   = booking_admin_query($filters);
$back    = 'admin/bookings' . ($query ? '?' . http_build_query($query) : '');

const ADMIN_BOOKINGS_PER_PAGE = 25;

// --- Toplu işlemler (POST + CSRF) ---------------------------------------
if (is_post()) {
    csrf_check();
    $ids = $_POST['ids'] ?? [];
    $ids = is_array($ids) ? array_filter($ids, 'is_string') : [];
    $action = post_str('action');
    if (!$ids) {
        flash('warning', at('bookings.none_selected'));
    } elseif ($action === 'delete') {
        $n = booking_delete_ids($ids, $me);
        flash('success', at('bookings.deleted_n', ['n' => $n]));
    } elseif (in_array($action, ['processed', 'cancelled'], true)) {
        $ids = array_slice(array_unique(array_map('intval', $ids)), 0, 500);
        // Her başvuru tek tek değiştirilir: durumu gerçekten değişen ve e-postası olan
        // başvurana e-posta gider. Güvenlik: merkez koşulu booking_change_status içinde.
        $count = ['changed' => 0, 'mailed' => 0, 'mail_failed' => 0, 'unchanged' => 0];
        foreach ($ids as $id) {
            $count[booking_change_status($id, $action)]++;
        }
        $n = $count['changed'] + $count['mailed'] + $count['mail_failed'];
        if ($count['mail_failed'] > 0) {
            flash('warning', at('bookings.updated_n_mail_failed', ['n' => $n, 'm' => $count['mailed'], 'f' => $count['mail_failed']]));
        } elseif ($count['mailed'] > 0) {
            flash('success', at('bookings.updated_n_mailed', ['n' => $n, 'm' => $count['mailed']]));
        } else {
            flash('success', at('bookings.updated_n', ['n' => $n]));
        }
    }
    redirect($back);
}

// --- Liste ----------------------------------------------------------------
[$from_where, $values] = booking_admin_where($filters);
$stmt = db()->prepare('SELECT COUNT(*) ' . $from_where);
$stmt->execute($values);
$total = (int) $stmt->fetchColumn();
$pages = max(1, (int) ceil($total / ADMIN_BOOKINGS_PER_PAGE));
$page  = get_page_number($pages);

$stmt = db()->prepare(BOOKING_ADMIN_SELECT . $from_where . ' ORDER BY b.created_at DESC, b.id DESC LIMIT ? OFFSET ?');
$items = fetch_page($stmt, $values, $page, ADMIN_BOOKINGS_PER_PAGE);

$pager_path  = 'admin/bookings';
$pager_query = $query;

require __DIR__ . '/templates/top.php';
?>
<div class="admin-page-head">
    <h1 class="h3 mb-0"><?= e(at('bookings.title')) ?></h1>
    <a class="btn btn-ghost btn-sm admin-btn-icon" href="<?= e(url('admin/bookings/export') . ($query ? '?' . http_build_query($query) : '')) ?>"><?= admin_icon('download') ?><?= e(at('bookings.export')) ?></a>
</div>

<form method="get" action="<?= e(url('admin/bookings')) ?>" class="admin-filters admin-filters-flex mb-3">
    <div>
        <label class="form-label small mb-1" for="f-q"><?= e(at('bookings.search')) ?></label>
        <input class="form-control form-control-sm" type="search" id="f-q" name="q" value="<?= e($filters['q']) ?>" maxlength="100"
               placeholder="<?= e(at('bookings.search_hint')) ?>">
    </div>
    <div>
        <label class="form-label small mb-1" for="f-status"><?= e(at('bookings.col_status')) ?></label>
        <select class="form-select form-select-sm" id="f-status" name="status">
            <option value=""><?= e(at('bookings.all')) ?></option>
            <?php foreach (BOOKING_STATUSES as $s): ?>
                <option value="<?= e($s) ?>"<?= $filters['status'] === $s ? ' selected' : '' ?>><?= e(booking_status_label($s)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="form-label small mb-1" for="f-type"><?= e(at('bookings.col_type')) ?></label>
        <select class="form-select form-select-sm" id="f-type" name="type">
            <option value=""><?= e(at('bookings.all')) ?></option>
            <option value="event"<?= $filters['type'] === 'event' ? ' selected' : '' ?>><?= e(at('bookings.type_event')) ?></option>
            <option value="visit"<?= $filters['type'] === 'visit' ? ' selected' : '' ?>><?= e(at('bookings.type_visit')) ?></option>
        </select>
    </div>
    <div>
        <label class="form-label small mb-1" for="f-when"><?= e(at('bookings.col_date')) ?></label>
        <select class="form-select form-select-sm" id="f-when" name="when">
            <option value=""><?= e(at('bookings.all')) ?></option>
            <option value="upcoming"<?= $filters['when'] === 'upcoming' ? ' selected' : '' ?>><?= e(at('bookings.when_upcoming')) ?></option>
            <option value="past"<?= $filters['when'] === 'past' ? ' selected' : '' ?>><?= e(at('bookings.when_past')) ?></option>
        </select>
    </div>
    <?php if ($scope === null): ?>
        <div>
            <label class="form-label small mb-1" for="f-center"><?= e(at('common.center')) ?></label>
            <select class="form-select form-select-sm" id="f-center" name="center">
                <option value=""><?= e(at('common.all_centers')) ?></option>
                <?php foreach ($centers as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"<?= $filters['center'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-outline-secondary btn-sm"><?= e(at('common.filter')) ?></button>
        <?php if ($query): ?>
            <a class="btn btn-link btn-sm" href="<?= e(url('admin/bookings')) ?>"><?= e(at('bookings.clear')) ?></a>
        <?php endif; ?>
    </div>
</form>

<p class="small text-muted mb-2"><?= e(at('bookings.count', ['n' => $total])) ?></p>

<?php if (!$items): ?>
    <p class="admin-empty"><?= e($query ? at('bookings.none_filtered') : at('bookings.none')) ?></p>
<?php else: ?>
    <form method="post" action="<?= e(url($back)) ?>">
        <?= csrf_field() ?>
        <div class="table-responsive admin-table-wrap">
            <table class="table align-middle admin-table">
                <thead>
                <tr>
                    <th scope="col" class="admin-col-check">
                        <input class="form-check-input" type="checkbox" data-check-all aria-label="<?= e(at('bookings.select_all')) ?>">
                    </th>
                    <th scope="col"><?= e(at('bookings.col_applicant')) ?></th>
                    <th scope="col"><?= e(at('bookings.col_for')) ?></th>
                    <th scope="col"><?= e(at('bookings.col_date')) ?></th>
                    <?php if ($scope === null): ?>
                        <th scope="col" class="admin-col-center"><?= e(at('common.center')) ?></th>
                    <?php endif; ?>
                    <th scope="col" class="text-end"><?= e(at('bookings.col_people')) ?></th>
                    <th scope="col"><?= e(at('bookings.col_status')) ?></th>
                    <th scope="col"><?= e(at('bookings.col_received')) ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $b): ?>
                    <tr<?= $b['status'] === 'new' ? ' class="admin-row-new"' : '' ?>>
                        <td class="admin-col-check">
                            <input class="form-check-input" type="checkbox" name="ids[]" value="<?= (int) $b['id'] ?>"
                                   aria-label="<?= e(at('bookings.select') . ': ' . booking_ref((int) $b['id'])) ?>">
                        </td>
                        <td>
                            <a class="admin-row-link" href="<?= e(url('admin/bookings/' . (int) $b['id'])) ?>"><?= e($b['applicant_name']) ?></a>
                            <div class="small text-muted"><?= e(booking_ref((int) $b['id'])) ?> · <?= e($b['phone']) ?></div>
                        </td>
                        <td>
                            <?= e(booking_admin_what($b)) ?>
                            <div class="small text-muted"><?= e(at($b['booking_type'] === 'visit' ? 'bookings.type_visit' : 'bookings.type_event')) ?></div>
                        </td>
                        <td class="text-nowrap"><?= e(booking_admin_when($b)) ?></td>
                        <?php if ($scope === null): ?>
                            <td class="admin-col-center"><?= e($b['center_name']) ?></td>
                        <?php endif; ?>
                        <td class="text-end"><?= (int) $b['participants'] ?></td>
                        <td><?= booking_status_badge($b['status']) ?> <?= booking_archived_badge($b) ?></td>
                        <td class="text-nowrap small"><?= e(admin_datetime($b['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="admin-bulk">
            <span class="small text-muted"><?= e(at('bookings.with_selected')) ?></span>
            <button type="submit" name="action" value="processed" class="btn btn-outline-secondary btn-sm"><?= e(at('bookings.mark_processed')) ?></button>
            <button type="submit" name="action" value="cancelled" class="btn btn-outline-secondary btn-sm"><?= e(at('bookings.mark_cancelled')) ?></button>
            <button type="submit" name="action" value="delete" class="btn btn-outline-danger btn-sm"
                    data-confirm="<?= e(at('bookings.confirm_delete_selected')) ?>"><?= e(at('common.delete')) ?></button>
        </div>
    </form>

    <?php require __DIR__ . '/templates/pagination.php'; ?>
<?php endif; ?>
<?php require __DIR__ . '/templates/bottom.php';
