<?php
// Ziyaret saatleri (/admin/visit-slots): merkezin haftalık ziyaret saatleri
// (gün, başlangıç, bitiş, kontenjan) ve belirli bir güne özel kontenjan değişiklikleri
// (ör. 12 Mayıs'ta 10:00-12:00 için 30 yerine 10 kişi; 0 = o gün bu saat kapalı).
// Admin üstten merkez seçer; editör yalnızca kendi merkezini görür.
// Yeni saat eklerken birden fazla gün seçilebilir: her gün için ayrı bir satır oluşur.

$me     = require_login();
$active = 'visit_slots';
$title  = at('slots.title');

$centers  = managed_centers();
$is_admin = is_admin();
$scope    = user_center_scope();          // null = admin, sayı = editörün merkezi
$today    = date('Y-m-d');

// Gösterilen merkez: editör için kendi merkezi; admin için ?center=3 (yoksa ilk merkez)
if ($is_admin) {
    $center_id = selected_center_from_query($centers) ?? (int) ($centers[0]['id'] ?? 0);
} else {
    $center_id = $scope;
}

// Bir ziyaret saatini numarasıyla okur. Yoksa veya kullanıcının merkezine ait
// değilse "bulunamadı" (404) sayfasını gösterip durur.
function load_visit_slot(?int $id): array
{
    $stmt = db()->prepare('SELECT id, center_id, weekday, start_time, end_time, capacity, is_active FROM visit_slots WHERE id = ?');
    $stmt->execute([$id ?? 0]);
    $slot = $stmt->fetch();
    // Güvenlik: başka merkezin kaydı "bulunamadı" gibi davranır (var olduğu bile belli olmasın)
    if (!$slot || !can_access_center((int) $slot['center_id'])) {
        render_admin('not_found');
        exit;
    }
    return $slot;
}

// Saat ve kontenjan alanlarını doğrular; hata listesi döndürür.
function visit_slot_errors(string $start, string $end, ?int $capacity): array
{
    $errors = [];
    if (!valid_time($start)) {
        $errors['start_time'] = at('common.err_time');
    }
    if (!valid_time($end)) {
        $errors['end_time'] = at('common.err_time');
    } elseif (!isset($errors['start_time']) && $end <= $start) {
        // "HH:MM" biçiminde metin karşılaştırması saat sırasıyla aynıdır
        $errors['end_time'] = at('slots.err_end');
    }
    if ($capacity === null || $capacity < 1 || $capacity > SLOT_MAX_CAPACITY) {
        $errors['capacity'] = at('slots.err_capacity', ['max' => SLOT_MAX_CAPACITY]);
    }
    return $errors;
}

// Bu sayfaya, verilen merkez seçili olarak döner
function visit_slots_redirect(int $center_id): void
{
    redirect('admin/visit-slots?center=' . $center_id);
}

$add_errors = [];                 // "yeni saat ekle" formunun hataları
const ADD_MAX_RANGES = 6;         // bir seferde en fazla 6 saat aralığı eklenebilir
$range_errors = [];               // saat aralığı satırlarının hataları: [satır no => hatalar]
$blank_range  = ['start_time' => '', 'end_time' => '', 'capacity' => ''];
$add = ['weekdays' => [], 'ranges' => [$blank_range, $blank_range], 'is_active' => 1];
$row_errors = [];                 // satır içi düzenleme hataları: [slot id => hatalar]
$row_values = [];                 // hatalı satırda formun yeniden gösterilecek değerleri
$ovr_errors = [];                 // kontenjan değişikliği formunun hataları
$ovr = ['slot_id' => null, 'date' => '', 'capacity' => '', 'note' => ''];

if (is_post()) {
    csrf_check();
    $action = post_str('action');

    // --- Yeni haftalık saat ---
    if ($action === 'add_slot') {
        // Seçilen günler (1 = Pazartesi ... 7 = Pazar); listede olmayan değerler atılır
        $raw_days = $_POST['weekdays'] ?? [];
        foreach (is_array($raw_days) ? $raw_days : [] as $v) {
            if (is_string($v) && preg_match('/^[1-7]$/', $v)) {
                $add['weekdays'][(int) $v] = (int) $v;    // anahtar = gün: aynı gün iki kez eklenmez
            }
        }
        ksort($add['weekdays']);
        $add['is_active'] = isset($_POST['is_active']) ? 1 : 0;

        // Saat aralıkları: start_time[], end_time[], capacity[] dizileri satır satır eşleşir.
        // Üçü de boş olan satır "kullanılmadı" sayılır; en çok ADD_MAX_RANGES satır okunur.
        $add['ranges'] = [];
        $raw = [];
        foreach (['start_time', 'end_time', 'capacity'] as $f) {
            $raw[$f] = is_array($_POST[$f] ?? null) ? array_values($_POST[$f]) : [];
        }
        for ($i = 0; $i < ADD_MAX_RANGES; $i++) {
            $row = [];
            foreach (['start_time', 'end_time', 'capacity'] as $f) {
                $row[$f] = is_string($raw[$f][$i] ?? null) ? trim($raw[$f][$i]) : '';
            }
            $add['ranges'][$i] = $row;
        }

        // Güvenlik: editörün merkezi oturumdan gelir; admin'in seçtiği merkez var olmalı
        $target = $is_admin ? post_int('center_id') : $scope;
        if (!in_array($target, center_ids($centers), true)) {
            render_admin('not_found');
            exit;
        }
        $center_id = $target;

        if (!$add['weekdays']) {
            $add_errors['weekdays'] = at('slots.err_weekday');
        }
        $used = [];                                   // doldurulmuş satırlar: [satır no => [start, end, kapasite]]
        foreach ($add['ranges'] as $i => $r) {
            if ($r['start_time'] === '' && $r['end_time'] === '' && $r['capacity'] === '') {
                continue;
            }
            $errs = visit_slot_errors($r['start_time'], $r['end_time'], ctype_digit($r['capacity']) ? (int) $r['capacity'] : null);
            if ($errs) {
                $range_errors[$i] = $errs;
            } else {
                $used[$i] = [$r['start_time'], $r['end_time'], (int) $r['capacity']];
            }
        }
        if (!$used && !$range_errors) {
            $add_errors['ranges'] = at('slots.err_range');
        }
        if ($range_errors) {
            $add_errors['ranges'] = at('common.fix_errors');
        }
        // Formdaki aralıklar birbiriyle çakışmasın
        if (!$add_errors) {
            foreach ($used as $i => $x) {
                foreach ($used as $j => $y) {
                    if ($j > $i && $x[0] < $y[1] && $y[0] < $x[1]) {
                        $add_errors['ranges'] = at('slots.err_range_overlap');
                    }
                }
            }
        }
        // Aynı gün, saatleri çakışan ikinci bir ziyaret saati eklenemez
        // (yoksa o saatin kontenjanı sitede iki kez sayılırdı)
        if (!$add_errors) {
            foreach ($add['weekdays'] as $day) {
                foreach ($used as $x) {
                    if (slot_overlaps($center_id, $day, $x[0], $x[1])) {
                        $add_errors['weekdays'] = at('slots.err_overlap', ['day' => at('day.' . $day)]);
                        break 2;
                    }
                }
            }
        }
        if (!$add_errors) {
            // Her gün x her aralık için bir satır; hepsi birlikte kaydedilir ya da hiçbiri
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO visit_slots (center_id, weekday, start_time, end_time, capacity, is_active) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $count = 0;
                foreach ($add['weekdays'] as $day) {
                    foreach ($used as $x) {
                        $stmt->execute([$center_id, $day, $x[0], $x[1], $x[2], $add['is_active']]);
                        $count++;
                    }
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;                 // hata log'a yazılır, kullanıcı genel hata sayfası görür
            }
            flash('success', at('slots.added', ['n' => $count]));
            visit_slots_redirect($center_id);
        }
    }

    // --- Haftalık saati düzenle (gün değiştirilemez; sil ve yeniden ekle) ---
    if ($action === 'update_slot') {
        $slot = load_visit_slot(post_int('id'));
        $center_id = (int) $slot['center_id'];
        $values = [
            'start_time' => post_str('start_time'),
            'end_time'   => post_str('end_time'),
            'capacity'   => post_str('capacity'),
            'is_active'  => isset($_POST['is_active']) ? 1 : 0,
        ];
        $errors = visit_slot_errors($values['start_time'], $values['end_time'], post_int('capacity'));
        if (!$errors && slot_overlaps($center_id, (int) $slot['weekday'], $values['start_time'], $values['end_time'], (int) $slot['id'])) {
            $errors['start_time'] = at('slots.err_overlap', ['day' => at('day.' . (int) $slot['weekday'])]);
        }
        if ($errors) {
            $row_errors[(int) $slot['id']] = $errors;
            $row_values[(int) $slot['id']] = $values;
        } else {
            // Güvenlik: merkez koşulu UPDATE'te de tekrar edilir (load_visit_slot kontrolüne ek güvence)
            $stmt = db()->prepare(
                'UPDATE visit_slots SET start_time = ?, end_time = ?, capacity = ?, is_active = ?
                  WHERE id = ? AND (? IS NULL OR center_id = ?)'
            );
            $stmt->execute([$values['start_time'], $values['end_time'], post_int('capacity'), $values['is_active'],
                            $slot['id'], $scope, $scope]);
            flash('success', at('slots.updated'));
            visit_slots_redirect($center_id);
        }
    }

    // --- Haftalık saati sil ---
    if ($action === 'delete_slot') {
        $slot = load_visit_slot(post_int('id'));
        $center_id = (int) $slot['center_id'];
        // Yaklaşan (iptal edilmemiş) randevusu olan saat silinmez; pasif yapılması önerilir.
        // Böylece randevu listesi bozulmaz.
        $stmt = db()->prepare(
            "SELECT COUNT(*) FROM bookings
              WHERE booking_type = 'visit' AND slot_id = ? AND visit_date >= ? AND status <> 'cancelled'"
        );
        $stmt->execute([$slot['id'], $today]);
        if ((int) $stmt->fetchColumn() > 0) {
            flash('danger', at('slots.err_has_bookings'));
        } else {
            // Bu saate ait güne özel kontenjanlar da silinir (veritabanı: ON DELETE CASCADE).
            // Güvenlik: merkez koşulu DELETE'te de tekrar edilir
            db()->prepare('DELETE FROM visit_slots WHERE id = ? AND (? IS NULL OR center_id = ?)')
                ->execute([$slot['id'], $scope, $scope]);
            flash('success', at('common.deleted'));
        }
        visit_slots_redirect($center_id);
    }

    // --- Merkezin bütün haftalık saatlerini sil ("Delete all") ---
    // Yaklaşan (iptal edilmemiş) randevusu olan saatler tek tek silmedeki gibi KORUNUR; gerisi silinir.
    if ($action === 'delete_all_slots') {
        // Güvenlik: editörün merkezi oturumdan gelir; admin'in seçtiği merkez var olmalı
        $target = $is_admin ? post_int('center_id') : $scope;
        if (!in_array($target, center_ids($centers), true)) {
            render_admin('not_found');
            exit;
        }
        $center_id = $target;
        $stmt = db()->prepare(
            "DELETE FROM visit_slots
              WHERE center_id = ?
                AND NOT EXISTS (SELECT 1 FROM bookings b
                                 WHERE b.booking_type = 'visit' AND b.slot_id = visit_slots.id
                                   AND b.visit_date >= ? AND b.status <> 'cancelled')"
        );
        $stmt->execute([$center_id, $today]);
        $deleted = $stmt->rowCount();
        $left = db()->prepare('SELECT COUNT(*) FROM visit_slots WHERE center_id = ?');
        $left->execute([$center_id]);
        $kept = (int) $left->fetchColumn();
        flash($kept > 0 ? 'danger' : 'success', $kept > 0
            ? at('slots.deleted_all_kept', ['n' => $deleted, 'k' => $kept])
            : at('slots.deleted_all', ['n' => $deleted]));
        visit_slots_redirect($center_id);
    }

    // --- Belirli bir günde kontenjan değişikliği (varsa günceller, yoksa ekler) ---
    if ($action === 'save_override') {
        $ovr['slot_id']  = post_int('slot_id');
        $ovr['date']     = post_str('date');
        $ovr['capacity'] = post_str('capacity');
        $ovr['note']     = post_str('note');
        $capacity        = post_int('capacity');

        if ($ovr['slot_id'] === null) {
            $ovr_errors['slot_id'] = at('ovr.err_slot');
        } else {
            // Güvenlik: saat kullanıcının merkezine ait değilse 404 (merkez kontrolü saatin merkezi üzerinden)
            $slot = load_visit_slot($ovr['slot_id']);
            $center_id = (int) $slot['center_id'];
        }
        if (!valid_date($ovr['date'])) {
            $ovr_errors['date'] = at('common.err_date');
        } elseif ($ovr['date'] < $today) {
            $ovr_errors['date'] = at('ovr.err_past');
        } elseif (isset($slot) && (int) date('N', strtotime($ovr['date'])) !== (int) $slot['weekday']) {
            // Seçilen tarih, saatin haftanın hangi gününe aitse o gün olmalı
            $ovr_errors['date'] = at('ovr.err_weekday', [
                'day'      => at('day.' . date('N', strtotime($ovr['date']))),
                'slot_day' => at('day.' . (int) $slot['weekday']),
            ]);
        }
        if ($capacity === null || $capacity > SLOT_MAX_CAPACITY) {
            $ovr_errors['capacity'] = at('ovr.err_capacity', ['max' => SLOT_MAX_CAPACITY]);
        }
        if (mb_strlen($ovr['note']) > 255) {
            $ovr_errors['note'] = at('content.too_long', ['n' => 255]);
        }

        if (!$ovr_errors) {
            $note = $ovr['note'] !== '' ? $ovr['note'] : null;
            // Aynı saat + aynı gün için tek kayıt olur (veritabanında benzersiz anahtar uq_vso_slot_date).
            // Tek sorgu: kayıt yoksa eklenir; varsa (ON DUPLICATE KEY) kontenjanı ve notu güncellenir.
            // rowCount(): 1 = yeni eklendi, 2 = güncellendi, 0 = aynı değerler zaten kayıtlıydı.
            $stmt = db()->prepare(
                'INSERT INTO visit_slot_overrides (slot_id, date, capacity, note) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE capacity = ?, note = ?'
            );
            $stmt->execute([$slot['id'], $ovr['date'], $capacity, $note, $capacity, $note]);
            $message = $stmt->rowCount() === 1 ? at('ovr.saved') : at('ovr.updated');
            // Yeni kontenjan, o gün zaten alınmış randevulardan azsa uyar (randevular silinmez)
            $stmt = db()->prepare(
                "SELECT COALESCE(SUM(participants), 0) FROM bookings
                  WHERE booking_type = 'visit' AND slot_id = ? AND visit_date = ? AND status <> 'cancelled'"
            );
            $stmt->execute([$slot['id'], $ovr['date']]);
            $booked = (int) $stmt->fetchColumn();
            if ($booked > $capacity) {
                flash('warning', $message . ' ' . at('ovr.booked_warning', ['n' => $booked]));
            } else {
                flash('success', $message);
            }
            visit_slots_redirect($center_id);
        }
    }

    // --- Kontenjan değişikliğini sil (o gün yeniden haftalık kontenjan geçerli olur) ---
    if ($action === 'delete_override') {
        $stmt = db()->prepare(
            'SELECT o.id, s.center_id FROM visit_slot_overrides o JOIN visit_slots s ON s.id = o.slot_id WHERE o.id = ?'
        );
        $stmt->execute([post_int('id') ?? 0]);
        $row = $stmt->fetch();
        // Güvenlik: merkez kontrolü, değişikliğin bağlı olduğu saatin merkezi üzerinden
        if (!$row || !can_access_center((int) $row['center_id'])) {
            render_admin('not_found');
            exit;
        }
        // Güvenlik: merkez koşulu DELETE'te de tekrar edilir (saatin merkezi üzerinden)
        db()->prepare(
            'DELETE FROM visit_slot_overrides
              WHERE id = ? AND slot_id IN (SELECT id FROM visit_slots WHERE ? IS NULL OR center_id = ?)'
        )->execute([$row['id'], $scope, $scope]);
        flash('success', at('common.deleted'));
        visit_slots_redirect((int) $row['center_id']);
    }
}

// --- Gösterilecek veriler (yalnızca seçili merkez) ---
$stmt = db()->prepare(
    'SELECT id, weekday, start_time, end_time, capacity, is_active
       FROM visit_slots WHERE center_id = ? ORDER BY weekday, start_time, end_time'
);
$stmt->execute([$center_id]);
$slots = $stmt->fetchAll();

// Günlere göre grupla: [1 => [saatler], 2 => [...]]
$slots_by_day = [];
foreach ($slots as $s) {
    $slots_by_day[(int) $s['weekday']][] = $s;
}

// Yaklaşan kontenjan değişiklikleri; her birinde o gün alınmış randevu sayısı da var
$stmt = db()->prepare(
    "SELECT o.id, o.date, o.capacity, o.note, s.weekday, s.start_time, s.end_time, s.capacity AS normal_capacity,
            (SELECT COALESCE(SUM(b.participants), 0) FROM bookings b
              WHERE b.booking_type = 'visit' AND b.slot_id = o.slot_id AND b.visit_date = o.date
                AND b.status <> 'cancelled') AS booked
       FROM visit_slot_overrides o
       JOIN visit_slots s ON s.id = o.slot_id
      WHERE s.center_id = ? AND o.date >= ?
   ORDER BY o.date, s.start_time"
);
$stmt->execute([$center_id, $today]);
$overrides = $stmt->fetchAll();

$center_name = '';
foreach ($centers as $c) {
    if ((int) $c['id'] === $center_id) {
        $center_name = $c['name'];
    }
}

require __DIR__ . '/templates/top.php';
?>
<h1 class="h3 mb-2"><?= e(at('slots.title')) ?></h1>
<p class="text-muted mb-3"><?= e(at('slots.intro')) ?></p>

<?php if (!$centers): ?>
    <p><?= e(at('common.not_found')) ?></p>
<?php else: ?>

<?php if ($is_admin): ?>
    <!-- Merkez seçimi: yalnızca hangi merkezin gösterileceğini seçer (GET; veri değiştirmez) -->
    <form method="get" action="<?= e(url('admin/visit-slots')) ?>" class="admin-filters mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-sm-8 col-lg-5">
                <label class="form-label small" for="filter-center"><?= e(at('common.center')) ?></label>
                <select class="form-select form-select-sm" id="filter-center" name="center">
                    <?php foreach ($centers as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"<?= $center_id === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto"><button type="submit" class="btn btn-outline-secondary btn-sm"><?= e(at('slots.show')) ?></button></div>
        </div>
    </form>
<?php else: ?>
    <p class="small text-muted"><?= e(at('common.center')) ?>: <strong><?= e($center_name) ?></strong></p>
<?php endif; ?>

<!-- ============ 1) Haftalık ziyaret saatleri ============ -->
<section class="mb-5" aria-labelledby="weekly-title">
    <h2 class="h5 mb-2" id="weekly-title"><?= e(at('slots.weekly')) ?></h2>

    <?php if ($row_errors): ?>
        <div class="alert alert-danger" role="alert"><?= e(at('slots.row_error')) ?></div>
    <?php endif; ?>

    <?php if (!$slots): ?>
        <div class="admin-card mb-3"><p class="mb-0"><?= e(at('slots.none')) ?></p></div>
    <?php else: ?>
        <div class="table-responsive admin-table-wrap mb-2">
            <table class="table align-middle admin-table slot-table">
                <thead>
                <tr>
                    <th scope="col"><?= e(at('slots.start')) ?></th>
                    <th scope="col"><?= e(at('slots.end')) ?></th>
                    <th scope="col"><?= e(at('slots.capacity')) ?></th>
                    <th scope="col"><?= e(at('slots.active')) ?></th>
                    <th scope="col"><span class="visually-hidden"><?= e(at('common.actions')) ?></span></th>
                </tr>
                </thead>
                <?php foreach ($slots_by_day as $day => $day_slots): ?>
                    <tbody>
                    <tr class="slot-day">
                        <th scope="rowgroup" colspan="5"><?= e(at('day.' . $day)) ?></th>
                    </tr>
                    <?php foreach ($day_slots as $s):
                        $sid  = (int) $s['id'];
                        $fid  = 'slot-' . $sid;                      // satırın form kimliği
                        $err  = $row_errors[$sid] ?? [];
                        $val  = $row_values[$sid] ?? [
                            'start_time' => format_time($s['start_time']), 'end_time' => format_time($s['end_time']),
                            'capacity'   => (string) $s['capacity'], 'is_active' => (int) $s['is_active'],
                        ];
                        $name = at('day.' . $day) . ' ' . format_time($s['start_time']) . '-' . format_time($s['end_time']);
                    ?>
                        <!-- Satırdaki alanlar form="..." ile satırın sonundaki forma bağlıdır
                             (tablo içinde form etiketi satırı saramaz) -->
                        <tr<?= $s['is_active'] ? '' : ' class="slot-inactive"' ?>>
                            <td>
                                <label class="visually-hidden" for="<?= e($fid) ?>-start"><?= e(at('slots.start') . ' (' . $name . ')') ?></label>
                                <?= time_select($fid . '-start', 'start_time', $val['start_time'], true, ' form-select-sm' . invalid_class($err, 'start_time'), '', $fid) ?>
                                <?= field_error($err, 'start_time') ?>
                            </td>
                            <td>
                                <label class="visually-hidden" for="<?= e($fid) ?>-end"><?= e(at('slots.end') . ' (' . $name . ')') ?></label>
                                <?= time_select($fid . '-end', 'end_time', $val['end_time'], true, ' form-select-sm' . invalid_class($err, 'end_time'), '', $fid) ?>
                                <?= field_error($err, 'end_time') ?>
                            </td>
                            <td>
                                <label class="visually-hidden" for="<?= e($fid) ?>-cap"><?= e(at('slots.capacity') . ' (' . $name . ')') ?></label>
                                <input class="form-control form-control-sm slot-cap<?= invalid_class($err, 'capacity') ?>" type="number"
                                       min="1" max="<?= SLOT_MAX_CAPACITY ?>" id="<?= e($fid) ?>-cap" name="capacity" form="<?= e($fid) ?>"
                                       value="<?= e($val['capacity']) ?>" required>
                                <?= field_error($err, 'capacity') ?>
                            </td>
                            <td>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="<?= e($fid) ?>-active" name="is_active"
                                           value="1" form="<?= e($fid) ?>"<?= $val['is_active'] ? ' checked' : '' ?>>
                                    <label class="form-check-label small" for="<?= e($fid) ?>-active">
                                        <span class="visually-hidden"><?= e($name) ?>: </span><?= e(at('slots.active')) ?>
                                    </label>
                                </div>
                            </td>
                            <td class="text-end text-nowrap">
                                <form method="post" id="<?= e($fid) ?>" action="<?= e(url('admin/visit-slots?center=' . $center_id)) ?>" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_slot">
                                    <input type="hidden" name="id" value="<?= $sid ?>">
                                    <button type="submit" class="btn btn-outline-secondary btn-sm"
                                            aria-label="<?= e(at('common.save') . ' ' . $name) ?>"><?= e(at('common.save')) ?></button>
                                </form>
                                <form method="post" action="<?= e(url('admin/visit-slots?center=' . $center_id)) ?>" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_slot">
                                    <input type="hidden" name="id" value="<?= $sid ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm"
                                            data-confirm="<?= e(at('slots.confirm_delete')) ?>"
                                            aria-label="<?= e(at('common.delete') . ' ' . $name) ?>"><?= e(at('common.delete')) ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                <?php endforeach; ?>
            </table>
        </div>
        <p class="form-text mb-3"><?= e(at('slots.weekday_fixed')) ?></p>
        <form method="post" class="mb-4" action="<?= e(url('admin/visit-slots?center=' . $center_id)) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_all_slots">
            <input type="hidden" name="center_id" value="<?= $center_id ?>">
            <button type="submit" class="btn btn-outline-danger btn-sm"
                    data-confirm="<?= e(at('slots.confirm_delete_all', ['center' => $center_name])) ?>"><?= e(at('slots.delete_all')) ?></button>
        </form>
    <?php endif; ?>

    <!-- Yeni haftalık saat -->
    <form method="post" class="admin-form" novalidate action="<?= e(url('admin/visit-slots?center=' . $center_id)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_slot">
        <input type="hidden" name="center_id" value="<?= $center_id ?>">
        <h3 class="h6 mb-3"><?= e(at('slots.add_title', ['center' => $center_name])) ?></h3>
        <?= required_legend() ?>

        <?php if ($add_errors): ?>
            <div class="alert alert-danger" role="alert"><?= e(at('common.fix_errors')) ?></div>
        <?php endif; ?>

        <!-- Birden fazla gün seçilebilir: her gün için aynı saatte ayrı bir satır eklenir -->
        <fieldset class="mb-3"<?= isset($add_errors['weekdays']) ? ' aria-describedby="weekdays-error"' : '' ?>>
            <legend class="form-label fs-6 mb-1"><?= e(at('slots.weekdays')) ?><?= required_mark() ?></legend>
            <div class="form-text mt-0 mb-2"><?= e(at('slots.weekdays_help')) ?></div>
            <!-- Hazır seçimler (yalnızca JS açıksa görünür): tek tıkla günleri işaretler -->
            <div class="mb-2 day-presets" hidden>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-days="1,2,3,4,5"><?= e(at('slots.preset_weekdays')) ?></button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-days="1,2,3,4,5,6,7"><?= e(at('slots.preset_all')) ?></button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-days="6,7"><?= e(at('slots.preset_weekend')) ?></button>
            </div>
            <div class="d-flex flex-wrap gap-3">
                <?php for ($d = 1; $d <= 7; $d++): ?>
                    <div class="form-check">
                        <input class="form-check-input<?= invalid_class($add_errors, 'weekdays') ?>" type="checkbox"
                               id="add-day-<?= $d ?>" name="weekdays[]" value="<?= $d ?>"<?= isset($add['weekdays'][$d]) ? ' checked' : '' ?>>
                        <label class="form-check-label" for="add-day-<?= $d ?>"><?= e(at('day.' . $d)) ?></label>
                    </div>
                <?php endfor; ?>
            </div>
            <?= field_error($add_errors, 'weekdays') ?>
        </fieldset>

        <!-- Saat aralıkları: ör. sabah 09:00-12:00 ve öğleden sonra 13:00-17:00. Boş bırakılan satır yok sayılır.
             JS açıksa "Add another time range" düğmesi satır ekler; JS kapalıysa en az 2 satır zaten görünür. -->
        <fieldset class="mb-3" id="ranges">
            <legend class="form-label fs-6 mb-1"><?= e(at('slots.ranges')) ?><?= required_mark() ?></legend>
            <div class="form-text mt-0 mb-2"><?= e(at('slots.ranges_help', ['max' => SLOT_MAX_CAPACITY])) ?></div>
            <?php
                // Gösterilecek satır sayısı: dolu olan son satıra kadar, en az 2
                $shown = 2;
                foreach ($add['ranges'] as $i => $r) {
                    if ($r['start_time'] !== '' || $r['end_time'] !== '' || $r['capacity'] !== '') {
                        $shown = max($shown, $i + 1);
                    }
                }
                $shown = min(count($add['ranges']), $shown);
            ?>
            <?php for ($i = 0; $i < ADD_MAX_RANGES; $i++):
                $r  = $add['ranges'][$i] ?? $blank_range;
                $re = $range_errors[$i] ?? [];
            ?>
                <div class="row g-2 mb-2 align-items-end range-row"<?= $i >= $shown ? ' hidden' : '' ?>>
                    <div class="col-4 col-md-3">
                        <label class="form-label small mb-1" for="add-start-<?= $i ?>"><?= e(at('slots.start')) ?></label>
                        <?= time_select('add-start-' . $i, 'start_time[]', $r['start_time'], false, invalid_class($re, 'start_time')) ?>
                        <?= field_error($re, 'start_time') ?>
                    </div>
                    <div class="col-4 col-md-3">
                        <label class="form-label small mb-1" for="add-end-<?= $i ?>"><?= e(at('slots.end')) ?></label>
                        <?= time_select('add-end-' . $i, 'end_time[]', $r['end_time'], false, invalid_class($re, 'end_time')) ?>
                        <?= field_error($re, 'end_time') ?>
                    </div>
                    <div class="col-4 col-md-3">
                        <label class="form-label small mb-1" for="add-capacity-<?= $i ?>"><?= e(at('slots.capacity')) ?></label>
                        <input class="form-control<?= invalid_class($re, 'capacity') ?>" type="number" min="1" max="<?= SLOT_MAX_CAPACITY ?>"
                               id="add-capacity-<?= $i ?>" name="capacity[]" value="<?= e($r['capacity']) ?>">
                        <?= field_error($re, 'capacity') ?>
                    </div>
                </div>
            <?php endfor; ?>
            <?= field_error($add_errors, 'ranges') ?>
            <button type="button" class="btn btn-outline-secondary btn-sm mt-1" id="add-range" hidden><?= e(at('slots.add_range')) ?></button>
        </fieldset>

        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="add-active" name="is_active" value="1"<?= $add['is_active'] ? ' checked' : '' ?>>
            <label class="form-check-label" for="add-active"><?= e(at('slots.active')) ?></label>
        </div>
        <button type="submit" class="btn btn-accent"><?= e(at('slots.add')) ?></button>
    </form>
</section>

<!-- ============ 2) Belirli bir günde kontenjan değişikliği ============ -->
<section aria-labelledby="ovr-title">
    <h2 class="h5 mb-2" id="ovr-title"><?= e(at('ovr.title')) ?></h2>
    <p class="text-muted"><?= e(at('ovr.intro')) ?></p>

    <div>
        <div class="mb-4">
            <h3 class="h6"><?= e(at('ovr.upcoming')) ?></h3>
            <?php if (!$overrides): ?>
                <div class="admin-card"><p class="mb-0"><?= e(at('ovr.none')) ?></p></div>
            <?php else: ?>
                <div class="table-responsive admin-table-wrap">
                    <table class="table align-middle admin-table admin-table-closed">
                        <thead>
                        <tr>
                            <th scope="col"><?= e(at('ovr.date')) ?></th>
                            <th scope="col"><?= e(at('ovr.slot')) ?></th>
                            <th scope="col"><?= e(at('ovr.capacity_col')) ?></th>
                            <th scope="col"><?= e(at('ovr.booked')) ?></th>
                            <th scope="col"><span class="visually-hidden"><?= e(at('common.actions')) ?></span></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($overrides as $o): ?>
                            <tr>
                                <td class="text-nowrap"><?= e(admin_date($o['date'])) ?></td>
                                <td class="text-nowrap"><?= e(format_time($o['start_time']) . '-' . format_time($o['end_time'])) ?></td>
                                <td>
                                    <span class="text-muted text-decoration-line-through"><?= (int) $o['normal_capacity'] ?></span>
                                    &rarr;
                                    <?php if ((int) $o['capacity'] === 0): ?>
                                        <span class="badge text-bg-secondary"><?= e(at('ovr.closed')) ?></span>
                                    <?php else: ?>
                                        <strong><?= (int) $o['capacity'] ?></strong>
                                    <?php endif; ?>
                                    <?php if ($o['note'] !== null && $o['note'] !== ''): ?>
                                        <div class="small text-muted"><?= e($o['note']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= (int) $o['booked'] ?>
                                    <?php if ((int) $o['booked'] > (int) $o['capacity']): ?>
                                        <span class="badge text-bg-warning"><?= e(at('ovr.over')) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <form method="post" action="<?= e(url('admin/visit-slots?center=' . $center_id)) ?>" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_override">
                                        <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm"
                                                data-confirm="<?= e(at('common.confirm_delete')) ?>"
                                                aria-label="<?= e(at('common.delete') . ' ' . admin_date($o['date']) . ' ' . format_time($o['start_time'])) ?>"><?= e(at('common.delete')) ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div>
            <form method="post" class="admin-form" novalidate action="<?= e(url('admin/visit-slots?center=' . $center_id)) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_override">
                <h3 class="h6 mb-3"><?= e(at('ovr.form_title')) ?></h3>

                <?php if (!$slots): ?>
                    <p class="mb-0"><?= e(at('ovr.need_slots')) ?></p>
                <?php else: ?>
                    <?= required_legend() ?>
                    <?php if ($ovr_errors): ?>
                        <div class="alert alert-danger" role="alert"><?= e(at('common.fix_errors')) ?></div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label" for="ovr-slot"><?= e(at('ovr.slot')) ?><?= required_mark() ?></label>
                        <select class="form-select<?= invalid_class($ovr_errors, 'slot_id') ?>" id="ovr-slot" name="slot_id" required>
                            <option value=""><?= e(at('ovr.choose_slot')) ?></option>
                            <?php foreach ($slots_by_day as $day => $day_slots): ?>
                                <optgroup label="<?= e(at('day.' . $day)) ?>">
                                    <?php foreach ($day_slots as $s): ?>
                                        <option value="<?= (int) $s['id'] ?>"<?= $ovr['slot_id'] === (int) $s['id'] ? ' selected' : '' ?>>
                                            <?= e(at('day.' . $day) . ' ' . format_time($s['start_time']) . '-' . format_time($s['end_time'])
                                                . ' (' . at('ovr.normally', ['n' => (int) $s['capacity']]) . ')'
                                                . ($s['is_active'] ? '' : ' - ' . at('slots.inactive'))) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error($ovr_errors, 'slot_id') ?>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="ovr-date"><?= e(at('ovr.date')) ?><?= required_mark() ?></label>
                            <input class="form-control<?= invalid_class($ovr_errors, 'date') ?>" type="date" id="ovr-date" name="date"
                                   value="<?= e($ovr['date']) ?>" min="<?= e($today) ?>" required aria-describedby="ovr-date-help">
                            <div class="form-text" id="ovr-date-help"><?= e(at('ovr.date_help')) ?></div>
                            <?= field_error($ovr_errors, 'date') ?>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="ovr-capacity"><?= e(at('ovr.capacity')) ?><?= required_mark() ?></label>
                            <input class="form-control<?= invalid_class($ovr_errors, 'capacity') ?>" type="number" min="0" max="<?= SLOT_MAX_CAPACITY ?>"
                                   id="ovr-capacity" name="capacity" value="<?= e($ovr['capacity']) ?>" required aria-describedby="ovr-capacity-help">
                            <div class="form-text" id="ovr-capacity-help"><?= e(at('ovr.capacity_help')) ?></div>
                            <?= field_error($ovr_errors, 'capacity') ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="ovr-note"><?= e(at('ovr.note')) ?></label>
                        <input class="form-control<?= invalid_class($ovr_errors, 'note') ?>" id="ovr-note" name="note"
                               value="<?= e($ovr['note']) ?>" maxlength="255" aria-describedby="ovr-note-help">
                        <div class="form-text" id="ovr-note-help"><?= e(at('ovr.note_help')) ?></div>
                        <?= field_error($ovr_errors, 'note') ?>
                    </div>

                    <button type="submit" class="btn btn-accent"><?= e(at('ovr.save')) ?></button>
                <?php endif; ?>
            </form>
        </div>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/templates/bottom.php';
