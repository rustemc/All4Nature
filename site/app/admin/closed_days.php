<?php
// Kapalı günler (/admin/closed-days): merkezin kapalı olduğu tarihleri listeler,
// aynı sayfada yeni kapalı gün ekler ve siler. Kapalı günler herkese açık takvimde
// görünür; o günlerde ziyaret randevusu alınamaz.
// Admin tüm merkezleri görür (üstte merkez filtresi), editör yalnızca kendi merkezini.
// Aynı merkezde çakışan iki kapalılık eklenemez; o tarihlerde etkinlik varsa kayıttan
// sonra uyarı gösterilir (kapalı gün yine eklenir).

$me     = require_login();
$active = 'closed_days';
$title  = at('closed.title');

const CLOSED_PAST_PER_PAGE = 50;          // geçmiş listesi sayfa başına satır

$centers    = managed_centers();
$is_admin   = is_admin();
$scope      = user_center_scope();                    // null = admin, sayı = editörün merkezi
$filter     = selected_center_from_query($centers);   // admin için ?center=3 (yoksa tüm merkezler)
$show_past  = ($_GET['past'] ?? '') === '1';
$today      = date('Y-m-d');

// Bu sayfanın adresi (filtreler korunarak); kayıttan sonra buraya dönülür
function closed_days_page_path(?int $center, bool $past): string
{
    $query = [];
    if ($center !== null) {
        $query['center'] = $center;
    }
    if ($past) {
        $query['past'] = 1;
    }
    return 'admin/closed-days' . ($query ? '?' . http_build_query($query) : '');
}

$errors = [];
$form = [
    'center_id' => $scope ?? $filter,
    'date_from' => '',
    'date_to'   => '',
    'note'      => '',
];

if (is_post()) {
    csrf_check();
    $action = post_str('action');

    if ($action === 'delete') {
        // Silinecek kaydı oku ve merkezini kontrol et
        $stmt = db()->prepare('SELECT id, center_id FROM closed_days WHERE id = ?');
        $stmt->execute([post_int('id') ?? 0]);
        $row = $stmt->fetch();
        // Güvenlik: başka merkezin kaydı "bulunamadı" gibi davranır (var olduğu bile belli olmasın)
        if (!$row || !can_access_center((int) $row['center_id'])) {
            render_admin('not_found');
            exit;
        }
        // Güvenlik: merkez koşulu DELETE'te de tekrar edilir (yukarıdaki kontrole ek güvence)
        db()->prepare('DELETE FROM closed_days WHERE id = ? AND (? IS NULL OR center_id = ?)')
            ->execute([$row['id'], $scope, $scope]);
        flash('success', at('common.deleted'));
        redirect(closed_days_page_path($filter, $show_past));
    }

    if ($action === 'add') {
        $form['date_from'] = post_str('date_from');
        $form['date_to']   = post_str('date_to');
        $form['note']      = post_str('note');

        // Güvenlik: editörün merkezi formdan değil oturumdan gelir (formdaki değer yok sayılır)
        if ($is_admin) {
            $form['center_id'] = post_int('center_id');
            // Seçilen merkez gerçekten var olmalı ($centers: yönetilebilen merkezler)
            if (!in_array($form['center_id'], center_ids($centers), true)) {
                $errors['center_id'] = at('closed.err_center');
            }
        } else {
            $form['center_id'] = $scope;
        }

        // Sunucu tarafı doğrulama
        if (!valid_date($form['date_from'])) {
            $errors['date_from'] = at('common.err_date');
        }
        if (!valid_date($form['date_to'])) {
            $errors['date_to'] = at('common.err_date');
        }
        if (!isset($errors['date_from']) && !isset($errors['date_to'])) {
            if ($form['date_to'] < $form['date_from']) {
                $errors['date_to'] = at('closed.err_to_before');
            } elseif ((strtotime($form['date_to']) - strtotime($form['date_from'])) / 86400 > 366) {
                $errors['date_to'] = at('closed.err_too_long');
            }
        }
        if (mb_strlen($form['note']) > 255) {
            $errors['note'] = at('content.too_long', ['n' => 255]);
        }
        // Aynı merkezde bu tarihlerle çakışan bir kapalılık zaten varsa eklenmez
        if (!$errors && center_closed_ranges($form['center_id'], $form['date_from'], $form['date_to'])) {
            $errors['date_from'] = at('closed.err_overlap');
        }

        if (!$errors) {
            $stmt = db()->prepare('INSERT INTO closed_days (center_id, date_from, date_to, note) VALUES (?, ?, ?, ?)');
            $stmt->execute([
                $form['center_id'], $form['date_from'], $form['date_to'],
                $form['note'] !== '' ? $form['note'] : null,
            ]);
            // O tarihlerde (iptal edilmemiş) etkinlik varsa uyar: etkinlik kendiliğinden değişmez
            $stmt = db()->prepare(
                "SELECT COUNT(*) FROM events
                  WHERE center_id = ? AND status <> 'cancelled' AND start_date <= ? AND end_date >= ?"
            );
            $stmt->execute([$form['center_id'], $form['date_to'], $form['date_from']]);
            $event_count = (int) $stmt->fetchColumn();
            if ($event_count > 0) {
                flash('warning', at('closed.added') . ' ' . at('closed.warn_events', ['n' => $event_count]));
            } else {
                flash('success', at('closed.added'));
            }
            redirect(closed_days_page_path($filter, false));
        }
    }
}

// --- Liste ---
// Güvenlik: editör için $scope kendi merkezidir; admin için filtre (null = hepsi)
$list_scope = $scope ?? $filter;
$pager_path  = 'admin/closed-days';
$pager_query = array_filter(['center' => $filter, 'past' => $show_past ? 1 : null]);
$page  = 1;
$pages = 1;
if ($show_past) {
    // Geçmiş: bitiş tarihi bugünden önce olanlar, en yeniden eskiye; yıllar içinde çok
    // satır birikebileceği için sayfalanır
    $stmt = db()->prepare('SELECT COUNT(*) FROM closed_days cd WHERE cd.date_to < ? AND (? IS NULL OR cd.center_id = ?)');
    $stmt->execute([$today, $list_scope, $list_scope]);
    $pages = max(1, (int) ceil((int) $stmt->fetchColumn() / CLOSED_PAST_PER_PAGE));
    $page  = get_page_number($pages);
    $stmt = db()->prepare(
        "SELECT cd.id, cd.center_id, cd.date_from, cd.date_to, cd.note, ce.name AS center_name
           FROM closed_days cd
           JOIN center_translations ce ON ce.center_id = cd.center_id AND ce.lang = 'en'
          WHERE cd.date_to < ? AND (? IS NULL OR cd.center_id = ?)
       ORDER BY cd.date_from DESC, cd.id DESC
          LIMIT ? OFFSET ?"
    );
    $rows = fetch_page($stmt, [$today, $list_scope, $list_scope], $page, CLOSED_PAST_PER_PAGE);
} else {
    // Şu an süren ve yaklaşanlar: bitiş tarihi bugün veya sonrası, en yakından uzağa
    $stmt = db()->prepare(
        "SELECT cd.id, cd.center_id, cd.date_from, cd.date_to, cd.note, ce.name AS center_name
           FROM closed_days cd
           JOIN center_translations ce ON ce.center_id = cd.center_id AND ce.lang = 'en'
          WHERE cd.date_to >= ? AND (? IS NULL OR cd.center_id = ?)
       ORDER BY cd.date_from, cd.date_to"
    );
    $stmt->execute([$today, $list_scope, $list_scope]);
    $rows = $stmt->fetchAll();
}

require __DIR__ . '/templates/top.php';
?>
<h1 class="h3 mb-2"><?= e(at('closed.title')) ?></h1>
<p class="text-muted mb-3"><?= e(at('closed.intro')) ?></p>

<?php if ($is_admin): ?>
    <!-- Merkez filtresi: yalnızca listeyi süzer (GET; veri değiştirmez) -->
    <form method="get" action="<?= e(url('admin/closed-days')) ?>" class="admin-filters mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-sm-8 col-lg-5">
                <label class="form-label small" for="filter-center"><?= e(at('common.center')) ?></label>
                <select class="form-select form-select-sm" id="filter-center" name="center">
                    <option value=""><?= e(at('common.all_centers')) ?></option>
                    <?php foreach ($centers as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"<?= $filter === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($show_past): ?><input type="hidden" name="past" value="1"><?php endif; ?>
            <div class="col-auto"><button type="submit" class="btn btn-outline-secondary btn-sm"><?= e(at('common.filter')) ?></button></div>
        </div>
    </form>
<?php endif; ?>

<div>
    <div class="mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <h2 class="h5 mb-0"><?= e($show_past ? at('closed.past') : at('closed.upcoming')) ?></h2>
            <a class="small" href="<?= e(url(closed_days_page_path($filter, !$show_past))) ?>">
                <?= e($show_past ? at('closed.hide_past') : at('closed.show_past')) ?>
            </a>
        </div>

        <?php if (!$rows): ?>
            <div class="admin-card"><p class="mb-0"><?= e(at('closed.none')) ?></p></div>
        <?php else: ?>
            <div class="table-responsive admin-table-wrap">
                <table class="table align-middle admin-table admin-table-closed">
                    <thead>
                    <tr>
                        <th scope="col"><?= e(at('closed.dates')) ?></th>
                        <?php if ($is_admin && $filter === null): ?>
                            <th scope="col" class="admin-col-center"><?= e(at('common.center')) ?></th>
                        <?php endif; ?>
                        <th scope="col"><?= e(at('closed.note_col')) ?></th>
                        <th scope="col"><span class="visually-hidden"><?= e(at('common.actions')) ?></span></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $r):
                        $is_now = $r['date_from'] <= $today && $r['date_to'] >= $today; ?>
                        <tr>
                            <td class="text-nowrap">
                                <?= e(admin_date($r['date_from'])) ?>
                                <?php if ($r['date_to'] !== $r['date_from']): ?>
                                    &ndash; <?= e(admin_date($r['date_to'])) ?>
                                <?php endif; ?>
                                <?php if ($is_now): ?>
                                    <span class="badge text-bg-warning ms-1"><?= e(at('closed.now')) ?></span>
                                <?php endif; ?>
                            </td>
                            <?php if ($is_admin && $filter === null): ?>
                                <td class="small admin-col-center"><?= e($r['center_name']) ?></td>
                            <?php endif; ?>
                            <td class="small"><?= e($r['note'] ?? '') ?></td>
                            <td class="text-end">
                                <form method="post" action="<?= e(url(closed_days_page_path($filter, $show_past))) ?>" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm"
                                            data-confirm="<?= e(at('common.confirm_delete')) ?>"
                                            aria-label="<?= e(at('common.delete') . ' ' . admin_date($r['date_from'])) ?>"><?= e(at('common.delete')) ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php require __DIR__ . '/templates/pagination.php'; ?>
            <p class="form-text mt-2"><?= e(at('closed.edit_hint')) ?></p>
        <?php endif; ?>
    </div>

    <div>
        <form method="post" class="admin-form" novalidate action="<?= e(url(closed_days_page_path($filter, $show_past))) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <h2 class="h5 mb-3"><?= e(at('closed.add')) ?></h2>
            <?= required_legend() ?>

            <?php if ($errors): ?>
                <div class="alert alert-danger" role="alert"><?= e(at('common.fix_errors')) ?></div>
            <?php endif; ?>

            <?php if ($is_admin): ?>
                <div class="mb-3">
                    <label class="form-label" for="center_id"><?= e(at('common.center')) ?><?= required_mark() ?></label>
                    <select class="form-select<?= invalid_class($errors, 'center_id') ?>" id="center_id" name="center_id" required>
                        <option value=""><?= e(at('closed.choose_center')) ?></option>
                        <?php foreach ($centers as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"<?= $form['center_id'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'center_id') ?>
                </div>
            <?php else: ?>
                <p class="small text-muted"><?= e(at('common.center')) ?>: <strong><?= e($centers[0]['name'] ?? '') ?></strong></p>
            <?php endif; ?>

            <div class="row g-3 mb-1">
                <div class="col-sm-6">
                    <label class="form-label" for="date_from"><?= e(at('closed.date_from')) ?><?= required_mark() ?></label>
                    <input class="form-control<?= invalid_class($errors, 'date_from') ?>" type="date" id="date_from"
                           name="date_from" value="<?= e($form['date_from']) ?>" required aria-describedby="date-help">
                    <?= field_error($errors, 'date_from') ?>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="date_to"><?= e(at('closed.date_to')) ?><?= required_mark() ?></label>
                    <input class="form-control<?= invalid_class($errors, 'date_to') ?>" type="date" id="date_to"
                           name="date_to" value="<?= e($form['date_to']) ?>" required aria-describedby="date-help">
                    <?= field_error($errors, 'date_to') ?>
                </div>
            </div>
            <div class="form-text mb-3" id="date-help"><?= e(at('closed.date_help')) ?></div>

            <div class="mb-3">
                <label class="form-label" for="note"><?= e(at('closed.note')) ?></label>
                <input class="form-control<?= invalid_class($errors, 'note') ?>" id="note" name="note"
                       value="<?= e($form['note']) ?>" maxlength="255" aria-describedby="note-help">
                <div class="form-text" id="note-help"><?= e(at('closed.note_help')) ?></div>
                <?= field_error($errors, 'note') ?>
            </div>

            <button type="submit" class="btn btn-accent"><?= e(at('closed.add')) ?></button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/templates/bottom.php';
