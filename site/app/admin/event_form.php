<?php
// Etkinlik ekleme (/admin/events/new), düzenleme ve silme (/admin/events/{id}).
// Admin her merkez için etkinlik girer; merkez editörü yalnızca kendi merkezi için
// (merkez alanı ona sabit gösterilir ve sunucuda her zaman kendi merkezine zorlanır).
// Başvurusu olan etkinlik silinmez; onun yerine durumu "Cancelled" yapılır.
// Kayıt sonrası uyarılar (kayıt yine yapılır): merkez o tarihlerde kapalıysa, yeni etkinliğin
// tarihi geçmişse, kontenjan alınmış yer sayısından azsa.

$me     = require_login();
$active = 'events';
$scope  = user_center_scope();                 // null = admin (tüm merkezler), sayı = editörün merkezi
$id     = $params['id'] ?? null;               // adresten gelen etkinlik numarası (yeni kayıtta yok)
$is_new = $id === null;

const EVENT_STATUSES = ['scheduled', 'completed', 'cancelled'];

// Yeni etkinliğin başlangıç değerleri
$event = [
    'center_id' => $scope, 'event_type_id' => null, 'start_date' => '', 'end_date' => '',
    'start_time' => '', 'duration_text' => '', 'capacity' => '', 'booking_open' => 0,
    'booking_from' => '', 'booking_until' => '', 'status' => 'scheduled',
];
$translations = [];

if (!$is_new) {
    $stmt = db()->prepare('SELECT * FROM events WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    // Güvenlik: başka merkezin etkinliği "yok" gibi gösterilir (404); varlığı bile belli olmaz
    if (!$row || !can_access_center((int) $row['center_id'])) {
        render_admin('not_found');
        exit;
    }
    $event = [
        'center_id'     => (int) $row['center_id'],
        'event_type_id' => (int) $row['event_type_id'],
        'start_date'    => $row['start_date'],
        'end_date'      => $row['end_date'],
        'start_time'    => format_time($row['start_time']),
        'duration_text' => (string) $row['duration_text'],
        'capacity'      => $row['capacity'] === null ? '' : (string) $row['capacity'],
        'booking_open'  => (int) $row['booking_open'],
        'booking_from'  => (string) $row['booking_from'],
        'booking_until' => (string) $row['booking_until'],
        'status'        => $row['status'],
    ];
    $original_center_id = (int) $row['center_id'];   // kayıttaki merkez (başvurulu etkinlik taşınamaz)
    $stmt = db()->prepare('SELECT lang, title, description FROM event_translations WHERE event_id = ?');
    $stmt->execute([$id]);
    $translations = translations_by_lang($stmt->fetchAll());
}
$saved_type_id = $event['event_type_id'];      // düzenlenen etkinliğin kayıtlı türü

// Merkez seçenekleri: admin tüm merkezleri görür, editör yalnızca kendi merkezini
$centers    = managed_centers();
$center_ids = center_ids($centers);

// Tür seçenekleri: aktif türler + (düzenlemede) etkinliğin şu anki türü pasif olsa bile
$stmt = db()->prepare(
    "SELECT t.id, t.is_active, tt.name FROM event_types t
       JOIN event_type_translations tt ON tt.event_type_id = t.id AND tt.lang = 'en'
      WHERE t.is_active = 1 OR t.id = ?
      ORDER BY t.sort_order, t.id"
);
$stmt->execute([$saved_type_id ?? 0]);
$types = $stmt->fetchAll();
$type_ids = array_map('intval', array_column($types, 'id'));

// Bu etkinliğe yapılmış başvuru sayısı (silme kontrolü ve bilgi için) ve alınmış yer
// sayısı (iptal edilmemiş başvurulardaki katılımcı toplamı; kontenjanın yanında gösterilir)
$booking_count = 0;
$seats_taken   = 0;
if (!$is_new) {
    $stmt = db()->prepare('SELECT COUNT(*) FROM bookings WHERE event_id = ?');
    $stmt->execute([$id]);
    $booking_count = (int) $stmt->fetchColumn();
    $seats_taken   = event_seats_taken((int) $id);
}

$errors = [];

if (is_post()) {
    csrf_check();                              // Güvenlik: başka siteden gönderilen formları reddet

    // --- Silme ---
    if (!$is_new && post_str('action') === 'delete') {
        // KVKK: başvurulardaki kişisel veri, hangi etkinliğe ait olduğunu sessizce kaybetmesin
        if ($booking_count > 0) {
            flash('danger', at('events.has_bookings', ['n' => $booking_count]));
            redirect('admin/events/' . (int) $id);
        }
        // Çeviriler ON DELETE CASCADE ile kendiliğinden silinir.
        // Güvenlik: merkez koşulu burada da tekrar edilir (yukarıdaki kontrole ek güvence)
        $stmt = db()->prepare('DELETE FROM events WHERE id = ? AND (? IS NULL OR center_id = ?)');
        $stmt->execute([$id, $scope, $scope]);
        flash('success', at('events.deleted'));
        redirect('admin/events');
    }

    // --- Kaydetme: formdan gelen değerler ---
    // Güvenlik: editörün merkezi formdan değil oturumdan gelir; sahte center_id işe yaramaz
    $event['center_id']     = $scope ?? post_int('center_id');
    $event['event_type_id'] = post_int('event_type_id');
    $event['start_date']    = post_str('start_date');
    $event['end_date']      = post_str('end_date');
    $event['start_time']    = post_str('start_time');
    $event['duration_text'] = post_str('duration_text');
    $event['capacity']      = post_str('capacity');
    $event['booking_open']  = isset($_POST['booking_open']) ? 1 : 0;
    $event['booking_from']  = post_str('booking_from');
    $event['booking_until'] = post_str('booking_until');
    $event['status']        = post_str('status');
    [$translations, $tr_errors] = post_translations(['title' => 255, 'description' => 5000], ['title']);
    $errors = $tr_errors;

    // --- Sunucu tarafı doğrulama (tarayıcıdaki kontrollere güvenilmez) ---
    if (!in_array($event['center_id'], $center_ids, true)) {
        $errors['center_id'] = at('events.err_center');
    } elseif (!$is_new && $booking_count > 0 && $event['center_id'] !== $original_center_id) {
        // Başvurusu olan etkinlik başka merkeze taşınamaz: başvurular eski merkezde kalır,
        // iki merkezin editörü arasında bölünürdü
        $errors['center_id'] = at('events.err_center_has_bookings');
    }
    if (!in_array($event['event_type_id'], $type_ids, true)) {
        $errors['event_type_id'] = at('events.err_type');
    }
    if (!valid_date($event['start_date'])) {
        $errors['start_date'] = at('common.err_date');
    }
    if ($event['end_date'] === '') {
        $event['end_date'] = $event['start_date'];       // boş bitiş = tek günlük etkinlik
    } elseif (!valid_date($event['end_date'])) {
        $errors['end_date'] = at('common.err_date');
    } elseif (empty($errors['start_date']) && $event['end_date'] < $event['start_date']) {
        // YYYY-MM-DD biçimindeki tarihler metin olarak karşılaştırılınca doğru sıralanır
        $errors['end_date'] = at('events.err_end_before_start');
    }
    if ($event['start_time'] !== '' && !valid_time($event['start_time'])) {
        $errors['start_time'] = at('common.err_time');
    }
    if (mb_strlen($event['duration_text']) > 60) {
        $errors['duration_text'] = at('events.err_duration');
    }
    $capacity = null;                                     // null = sınırsız
    if ($event['capacity'] !== '') {
        $capacity = post_int('capacity');
        if ($capacity === null || $capacity < 1 || $capacity > MAX_CAPACITY) {
            $errors['capacity'] = at('events.err_capacity', ['max' => MAX_CAPACITY]);
        }
    }
    if ($event['booking_from'] !== '' && !valid_date($event['booking_from'])) {
        $errors['booking_from'] = at('common.err_date');
    }
    if ($event['booking_until'] !== '' && !valid_date($event['booking_until'])) {
        $errors['booking_until'] = at('common.err_date');
    }
    if ($event['booking_from'] !== '' && $event['booking_until'] !== ''
        && empty($errors['booking_from']) && empty($errors['booking_until'])
        && $event['booking_until'] < $event['booking_from']) {
        $errors['booking_until'] = at('events.err_until_before_from');
    }
    // Başvuru tarihleri etkinlik bittikten sonra olamaz
    $dates_ok = empty($errors['start_date']) && empty($errors['end_date']);
    if ($dates_ok && $event['booking_from'] !== '' && empty($errors['booking_from'])
        && $event['booking_from'] > $event['end_date']) {
        $errors['booking_from'] = at('events.err_from_after_end');
    }
    if ($dates_ok && $event['booking_until'] !== '' && empty($errors['booking_until'])
        && $event['booking_until'] > $event['end_date']) {
        $errors['booking_until'] = at('events.err_until_after_end');
    }
    if (!in_array($event['status'], EVENT_STATUSES, true)) {
        $errors['status'] = at('events.err_status');
        $event['status'] = 'scheduled';
    }

    if (!$errors) {
        // Veritabanına yazılacak değerler (boş alanlar NULL olarak saklanır)
        $values = [
            $event['center_id'], $event['event_type_id'], $event['start_date'], $event['end_date'],
            $event['start_time'] === '' ? null : $event['start_time'],
            $event['duration_text'] === '' ? null : $event['duration_text'],
            $capacity, $event['booking_open'],
            $event['booking_from'] === '' ? null : $event['booking_from'],
            $event['booking_until'] === '' ? null : $event['booking_until'],
            $event['status'],
        ];

        // Etkinlik ve çevirileri birlikte kaydedilir: biri başarısız olursa hiçbiri kaydedilmez
        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($is_new) {
                $stmt = $pdo->prepare(
                    'INSERT INTO events (center_id, event_type_id, start_date, end_date, start_time, duration_text,
                                         capacity, booking_open, booking_from, booking_until, status, created_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute(array_merge($values, [(int) $me['id']]));
                $id = (int) $pdo->lastInsertId();
            } else {
                // Güvenlik: merkez koşulu UPDATE'te de tekrar edilir (editör başka merkezin kaydını değiştiremez)
                $stmt = $pdo->prepare(
                    'UPDATE events SET center_id = ?, event_type_id = ?, start_date = ?, end_date = ?, start_time = ?,
                                       duration_text = ?, capacity = ?, booking_open = ?, booking_from = ?,
                                       booking_until = ?, status = ?
                      WHERE id = ? AND (? IS NULL OR center_id = ?)'
                );
                $stmt->execute(array_merge($values, [$id, $scope, $scope]));
            }
            // Eski çeviriler silinir, yalnızca doldurulan diller yeniden yazılır
            $pdo->prepare('DELETE FROM event_translations WHERE event_id = ?')->execute([$id]);
            $insert = $pdo->prepare(
                'INSERT INTO event_translations (event_id, lang, title, description) VALUES (?, ?, ?, ?)'
            );
            foreach ($translations as $lang => $tr) {
                $insert->execute([$id, $lang, $tr['title'], $tr['description'] === '' ? null : $tr['description']]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;                          // hata log'a yazılır, kullanıcı genel hata sayfası görür
        }
        // Kayıt yapıldı; dikkat edilmesi gereken durumlar varsa sarı uyarı olarak gösterilir
        $warnings = [];
        $closed = center_closed_ranges((int) $event['center_id'], $event['start_date'], $event['end_date']);
        if ($closed) {
            $ranges = [];
            foreach ($closed as $c) {
                $ranges[] = admin_date($c['date_from'])
                    . ($c['date_to'] !== $c['date_from'] ? ' – ' . admin_date($c['date_to']) : '');
            }
            $warnings[] = at('events.warn_closed', ['dates' => implode(', ', $ranges)]);
        }
        if ($is_new && $event['end_date'] < date('Y-m-d')) {
            $warnings[] = at('events.warn_past');
        }
        if ($capacity !== null && $capacity < $seats_taken) {
            $warnings[] = at('events.warn_capacity', ['n' => $seats_taken]);
        }
        $message = $is_new ? at('events.created') : at('events.updated');
        if ($warnings) {
            flash('warning', $message . ' ' . implode(' ', $warnings));
        } else {
            flash('success', $message);
        }
        redirect('admin/events');
    }
}

// Editörün sabit merkez adı (formda salt okunur gösterilir)
$fixed_center_name = $scope !== null && $centers ? $centers[0]['name'] : '';

$title = $is_new ? at('events.new') : at('events.edit');
require __DIR__ . '/templates/top.php';
?>
<p><a class="admin-back" href="<?= e(url('admin/events')) ?>"><?= admin_icon('back') ?><?= e(at('events.title')) ?></a></p>
<h1 class="h3 mb-3"><?= e($title) ?></h1>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert"><?= e(at('common.fix_errors')) ?></div>
<?php endif; ?>
<?php if ($booking_count > 0): ?>
    <div class="alert alert-info" role="status"><?= e(at('events.bookings_info', ['n' => $booking_count])) ?></div>
<?php endif; ?>

<form method="post" class="admin-form" novalidate
      action="<?= e(url($is_new ? 'admin/events/new' : 'admin/events/' . (int) $id)) ?>">
    <?= csrf_field() ?>
    <?= required_legend() ?>

    <fieldset class="mb-4">
        <legend class="h5"><?= e(at('events.section_when')) ?></legend>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <?php if ($scope === null): ?>
                    <label class="form-label" for="center_id"><?= e(at('events.center')) ?><?= required_mark() ?></label>
                    <select class="form-select<?= invalid_class($errors, 'center_id') ?>" id="center_id" name="center_id" required>
                        <option value=""><?= e(at('events.choose_center')) ?></option>
                        <?php foreach ($centers as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"<?= (int) $event['center_id'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'center_id') ?>
                <?php else: ?>
                    <!-- Editör merkezi değiştiremez; değer sunucuda zaten kendi merkezine zorlanır.
                         Uzun merkez adı kesilmesin diye kutu değil düz metin. -->
                    <div class="form-label"><?= e(at('events.center')) ?></div>
                    <p class="admin-fixed-value mb-1"><?= e($fixed_center_name) ?></p>
                    <div class="form-text"><?= e(at('events.center_fixed')) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="event_type_id"><?= e(at('events.type')) ?><?= required_mark() ?></label>
                <select class="form-select<?= invalid_class($errors, 'event_type_id') ?>" id="event_type_id" name="event_type_id" required>
                    <option value=""><?= e(at('events.choose_type')) ?></option>
                    <?php foreach ($types as $t): ?>
                        <option value="<?= (int) $t['id'] ?>"<?= (int) $event['event_type_id'] === (int) $t['id'] ? ' selected' : '' ?>>
                            <?= e($t['name']) ?><?= $t['is_active'] ? '' : ' ' . e(at('events.inactive_type')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'event_type_id') ?>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-md-3">
                <label class="form-label" for="start_date"><?= e(at('events.start_date')) ?><?= required_mark() ?></label>
                <input class="form-control<?= invalid_class($errors, 'start_date') ?>" id="start_date" name="start_date"
                       type="date" value="<?= e($event['start_date']) ?>" required>
                <?= field_error($errors, 'start_date') ?>
            </div>
            <div class="col-sm-6 col-md-3">
                <label class="form-label" for="end_date"><?= e(at('events.end_date')) ?></label>
                <input class="form-control<?= invalid_class($errors, 'end_date') ?>" id="end_date" name="end_date"
                       type="date" value="<?= e($event['end_date']) ?>" aria-describedby="end-help">
                <div class="form-text" id="end-help"><?= e(at('events.end_date_help')) ?></div>
                <?= field_error($errors, 'end_date') ?>
            </div>
            <div class="col-sm-6 col-md-3">
                <label class="form-label" for="start_time"><?= e(at('events.start_time')) ?></label>
                <input class="form-control<?= invalid_class($errors, 'start_time') ?>" id="start_time" name="start_time"
                       type="time" value="<?= e($event['start_time']) ?>" aria-describedby="time-help">
                <div class="form-text" id="time-help"><?= e(at('events.start_time_help')) ?></div>
                <?= field_error($errors, 'start_time') ?>
            </div>
            <div class="col-sm-6 col-md-3">
                <label class="form-label" for="duration_text"><?= e(at('events.duration')) ?></label>
                <input class="form-control<?= invalid_class($errors, 'duration_text') ?>" id="duration_text" name="duration_text"
                       value="<?= e($event['duration_text']) ?>" maxlength="60" aria-describedby="duration-help">
                <div class="form-text" id="duration-help"><?= e(at('events.duration_help')) ?></div>
                <?= field_error($errors, 'duration_text') ?>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-sm-6">
                <label class="form-label" for="status"><?= e(at('events.status')) ?><?= required_mark() ?></label>
                <select class="form-select<?= invalid_class($errors, 'status') ?>" id="status" name="status">
                    <?php foreach (EVENT_STATUSES as $s): ?>
                        <option value="<?= e($s) ?>"<?= $event['status'] === $s ? ' selected' : '' ?>><?= e(at('events.status_' . $s)) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'status') ?>
            </div>
        </div>
    </fieldset>

    <fieldset class="admin-fieldset mb-4">
        <legend class="h6"><?= e(at('events.section_booking')) ?></legend>

        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="booking_open" name="booking_open" value="1"<?= $event['booking_open'] ? ' checked' : '' ?>>
            <label class="form-check-label" for="booking_open"><?= e(at('events.booking_open')) ?></label>
        </div>

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="capacity"><?= e(at('events.capacity')) ?></label>
                <input class="form-control<?= invalid_class($errors, 'capacity') ?>" id="capacity" name="capacity"
                       value="<?= e($event['capacity']) ?>" inputmode="numeric" maxlength="6" aria-describedby="capacity-help">
                <div class="form-text" id="capacity-help">
                    <?= e(at('events.capacity_help')) ?>
                    <?php if (!$is_new): ?>
                        <strong class="d-block"><?= e(at('events.booked_now', ['n' => $seats_taken])) ?></strong>
                    <?php endif; ?>
                </div>
                <?= field_error($errors, 'capacity') ?>
            </div>
            <!-- Başvuru tarihleri ve onların açıklaması bir arada -->
            <div class="col-md-8">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="booking_from"><?= e(at('events.booking_from')) ?></label>
                        <input class="form-control<?= invalid_class($errors, 'booking_from') ?>" id="booking_from" name="booking_from"
                               type="date" value="<?= e($event['booking_from']) ?>" aria-describedby="window-help">
                        <?= field_error($errors, 'booking_from') ?>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="booking_until"><?= e(at('events.booking_until')) ?></label>
                        <input class="form-control<?= invalid_class($errors, 'booking_until') ?>" id="booking_until" name="booking_until"
                               type="date" value="<?= e($event['booking_until']) ?>" aria-describedby="window-help">
                        <?= field_error($errors, 'booking_until') ?>
                    </div>
                </div>
                <div class="form-text" id="window-help"><?= e(at('events.booking_window_help')) ?></div>
            </div>
        </div>
    </fieldset>

    <fieldset class="mb-3">
        <legend class="h5"><?= e(at('events.section_text')) ?></legend>
        <?php
        $lang_fields = [
            ['name' => 'title', 'label' => at('events.field_title'), 'type' => 'text', 'max' => 255, 'required' => true],
            ['name' => 'description', 'label' => at('events.field_description'), 'type' => 'textarea', 'max' => 5000, 'required' => false, 'rows' => 8],
        ];
        require __DIR__ . '/templates/lang_tabs.php';
        ?>
    </fieldset>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-accent"><?= e(at('common.save')) ?></button>
        <a class="btn btn-outline-secondary" href="<?= e(url('admin/events')) ?>"><?= e(at('common.cancel')) ?></a>
    </div>
</form>

<?php if (!$is_new): ?>
    <!-- Silme ayrı ve küçük bir form: POST + CSRF; tarayıcı önce onay sorar (admin.js) -->
    <form method="post" class="admin-form admin-danger-zone mt-4" action="<?= e(url('admin/events/' . (int) $id)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <h2 class="h6"><?= e(at('events.delete_title')) ?></h2>
        <p class="form-text"><?= e(at('events.delete_help')) ?></p>
        <button type="submit" class="btn btn-outline-danger btn-sm"
                data-confirm="<?= e(at('common.confirm_delete')) ?>"><?= e(at('common.delete')) ?></button>
    </form>
<?php endif; ?>
<?php require __DIR__ . '/templates/bottom.php';
