<?php
// Tek başvurunun ayrıntısı: /admin/bookings/{id}. Başvuranın bilgileri, ne için ve hangi
// tarihe başvurduğu, onay zamanı. Personel durumu değiştirir, iç not yazar veya siler.
// Yeni (açılmamış) bir başvuru açılınca kendiliğinden "Seen" olur.
// Güvenlik: editör yalnızca kendi merkezinin başvurusunu açabilir; başkasınınki "bulunamadı".

$me    = require_login();
$title = at('bookings.detail_title');
$active = 'bookings';
$scope = user_center_scope();
$id    = (int) ($params['id'] ?? 0);

const BOOKING_ADMIN_NOTE_MAX = 2000;

function load_admin_booking(int $id, ?int $scope): ?array
{
    $stmt = db()->prepare(
        BOOKING_ADMIN_SELECT . ", b.adult_confirmed, b.admin_note, b.updated_at
          FROM bookings b
     LEFT JOIN events ev ON ev.id = b.event_id
     LEFT JOIN event_translations et ON et.event_id = b.event_id AND et.lang = 'en'
          JOIN center_translations ct ON ct.center_id = b.center_id AND ct.lang = 'en'
         WHERE b.id = ? AND (? IS NULL OR b.center_id = ?)"
    );
    $stmt->execute([$id, $scope, $scope]);
    $row = $stmt->fetch();
    return $row ?: null;
}

$b = load_admin_booking($id, $scope);
if ($b === null) {
    render_admin('not_found');
    exit;
}

$errors = [];
$note   = (string) ($b['admin_note'] ?? '');
$status = $b['status'];

if (is_post()) {
    csrf_check();
    $action = post_str('action');
    if ($action === 'delete') {
        booking_delete_ids([$id], $me);
        flash('success', at('bookings.deleted_one', ['ref' => booking_ref($id)]));
        redirect('admin/bookings');
    }
    if ($action === 'save') {
        $status = post_str('status');
        $note   = post_str('admin_note');
        if (!in_array($status, BOOKING_STATUSES, true)) {
            $errors['status'] = at('bookings.err_status');
        }
        if (mb_strlen($note) > BOOKING_ADMIN_NOTE_MAX) {
            $errors['admin_note'] = at('bookings.err_note', ['max' => BOOKING_ADMIN_NOTE_MAX]);
        }
        if (!$errors) {
            // Güvenlik: merkez koşulu UPDATE'te de tekrar edilir
            db()->prepare('UPDATE bookings SET admin_note = ? WHERE id = ? AND (? IS NULL OR center_id = ?)')
                ->execute([$note !== '' ? $note : null, $id, $scope, $scope]);
            // Durum ayrı kaydedilir: değiştiyse ve Confirmed/Cancelled olduysa başvurana e-posta gider
            $result = booking_change_status($id, $status);
            if ($result === 'mailed') {
                flash('success', at('bookings.saved_mailed'));
            } elseif ($result === 'mail_failed') {
                flash('warning', at('bookings.saved_mail_failed'));
            } else {
                flash('success', at('bookings.saved'));
            }
            redirect('admin/bookings/' . $id);
        }
    }
} elseif ($b['status'] === 'new') {
    // Açıldı: "New" -> "Seen". (Listedeki "yeni" sayısı azalır.)
    db()->prepare("UPDATE bookings SET status = 'read' WHERE id = ? AND status = 'new' AND (? IS NULL OR center_id = ?)")
        ->execute([$id, $scope, $scope]);
    $b['status'] = $status = 'read';
}

$ref = booking_ref($id);
$title = $ref . ' · ' . at('bookings.detail_title');
require __DIR__ . '/templates/top.php';
?>
<a class="btn btn-ghost btn-sm admin-btn-icon mb-3" href="<?= e(url('admin/bookings')) ?>"><?= admin_icon('back') ?><?= e(at('bookings.back')) ?></a>

<div class="admin-page-head">
    <div>
        <p class="small text-muted mb-1"><?= e($ref) ?> · <?= e(at($b['booking_type'] === 'visit' ? 'bookings.type_visit' : 'bookings.type_event')) ?></p>
        <h1 class="h3 mb-0"><?= e($b['applicant_name']) ?></h1>
    </div>
    <?= booking_status_badge($b['status']) ?>
    <?= booking_archived_badge($b) ?>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <section class="admin-card mb-4" aria-labelledby="bk-what">
            <h2 class="h5" id="bk-what"><?= e(at('bookings.section_what')) ?></h2>
            <dl class="admin-dl mb-0">
                <dt><?= e(at('bookings.col_for')) ?></dt>
                <dd>
                    <?php if ($b['booking_type'] === 'event' && $b['event_id'] !== null): ?>
                        <a href="<?= e(url('admin/events/' . (int) $b['event_id'])) ?>"><?= e(booking_admin_what($b)) ?></a>
                    <?php else: ?>
                        <?= e(booking_admin_what($b)) ?>
                    <?php endif; ?>
                </dd>
                <dt><?= e(at('bookings.col_date')) ?></dt>
                <dd><?= e(booking_admin_when($b)) ?></dd>
                <dt><?= e(at('common.center')) ?></dt>
                <dd><?= e($b['center_name']) ?></dd>
                <dt><?= e(at('bookings.col_people')) ?></dt>
                <dd><?= (int) $b['participants'] ?></dd>
                <?php if ($b['notes'] !== null && $b['notes'] !== ''): ?>
                    <dt><?= e(at('bookings.notes')) ?></dt>
                    <!-- nl2br: satır sonları korunur; e() önce çalıştığı için güvenli -->
                    <dd class="admin-notes"><?= nl2br(e($b['notes'])) ?></dd>
                <?php endif; ?>
            </dl>
        </section>

        <section class="admin-card" aria-labelledby="bk-who">
            <h2 class="h5" id="bk-who"><?= e(at('bookings.section_who')) ?></h2>
            <dl class="admin-dl mb-0">
                <dt><?= e(at('bookings.applicant')) ?></dt>
                <dd><?= e($b['applicant_name']) ?></dd>
                <dt><?= e(at('bookings.phone')) ?></dt>
                <!-- tel: linki: telefonda dokununca arar. Yalnızca rakam ve + bırakılır. -->
                <dd><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $b['phone'])) ?>"><?= e($b['phone']) ?></a></dd>
                <dt><?= e(at('bookings.email')) ?></dt>
                <dd><?= $b['email'] ? '<a href="mailto:' . e($b['email']) . '">' . e($b['email']) . '</a>' : '—' ?></dd>
                <dt><?= e(at('bookings.from')) ?></dt>
                <dd><?= e($b['city']) ?>, <?= e($b['country']) ?></dd>
                <dt><?= e(at('bookings.lang')) ?></dt>
                <dd><?= e(LANGUAGES[$b['lang']] ?? $b['lang']) ?></dd>
                <dt><?= e(at('bookings.consent')) ?></dt>
                <dd><?= e(at('bookings.consent_value', ['date' => admin_datetime($b['consent_at'])])) ?></dd>
                <dt><?= e(at('bookings.col_received')) ?></dt>
                <dd><?= e(admin_datetime($b['created_at'])) ?></dd>
            </dl>
        </section>
    </div>

    <div class="col-xl-5">
        <section class="admin-card mb-4" aria-labelledby="bk-handle">
            <h2 class="h5" id="bk-handle"><?= e(at('bookings.section_handle')) ?></h2>
            <form method="post" action="<?= e(url('admin/bookings/' . $id)) ?>" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <div class="mb-3">
                    <label class="form-label" for="status"><?= e(at('bookings.col_status')) ?></label>
                    <select class="form-select<?= invalid_class($errors, 'status') ?>" id="status" name="status" aria-describedby="status-help">
                        <?php foreach (BOOKING_STATUSES as $s): ?>
                            <option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e(booking_status_label($s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text" id="status-help"><?= e(at('bookings.status_help')) ?></div>
                    <?= field_error($errors, 'status') ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="admin_note"><?= e(at('bookings.admin_note')) ?></label>
                    <textarea class="form-control<?= invalid_class($errors, 'admin_note') ?>" id="admin_note" name="admin_note" rows="4"
                              maxlength="<?= BOOKING_ADMIN_NOTE_MAX ?>" aria-describedby="note-help"><?= e($note) ?></textarea>
                    <div class="form-text" id="note-help"><?= e(at('bookings.admin_note_help')) ?></div>
                    <?= field_error($errors, 'admin_note') ?>
                </div>
                <button type="submit" class="btn btn-accent"><?= e(at('common.save')) ?></button>
            </form>
        </section>

        <section class="admin-card admin-danger-zone" aria-labelledby="bk-delete">
            <h2 class="h6" id="bk-delete"><?= e(at('bookings.delete_title')) ?></h2>
            <p class="small text-muted"><?= e(at('bookings.delete_help')) ?></p>
            <form method="post" action="<?= e(url('admin/bookings/' . $id)) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="btn btn-outline-danger btn-sm" data-confirm="<?= e(at('common.confirm_delete')) ?>"><?= e(at('common.delete')) ?></button>
            </form>
        </section>
    </div>
</div>
<?php require __DIR__ . '/templates/bottom.php';
