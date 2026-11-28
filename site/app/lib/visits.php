<?php
// Merkez ziyaretleriyle ilgili okuma fonksiyonları: kapalı günler, haftalık
// ziyaret saatleri ve o güne özel kontenjan değişiklikleri. Ziyaret randevu
// formu ve herkese açık takvim bunları kullanır. Ayrıca panel sayfaları için
// "bu kullanıcının yönetebildiği merkezler" yardımcıları burada.

// Merkez bu tarihte kapalı mı? (closed_days tablosunda bu günü kapsayan bir satır var mı)
// $date: "2026-12-05" biçiminde
function center_closed_on(int $center_id, string $date): bool
{
    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM closed_days WHERE center_id = ? AND date_from <= ? AND date_to >= ?'
    );
    $stmt->execute([$center_id, $date, $date]);
    return (int) $stmt->fetchColumn() > 0;
}

// Bir merkezin belirli bir gündeki ziyaret saatleri.
// Her satır: id, start (ör. "10:00"), end, label ("10:00-12:00"), capacity (o günkü
// geçerli kontenjan: o güne özel değişiklik varsa o, yoksa haftalık şablondaki),
// booked (iptal edilmemiş randevulardaki toplam kişi), seats_left, is_full,
// is_closed (o gün bu saat için kontenjan 0 girilmiş).
// Merkez o gün kapalıysa, tarih geçmişteyse, tarih hatalıysa veya merkez
// pasifse boş dizi döner.
function visit_slots_for_date(int $center_id, string $date): array
{
    if (!valid_date($date) || $date < date('Y-m-d')) {
        return [];
    }
    if (center_closed_on($center_id, $date)) {
        return [];
    }
    $weekday = (int) date('N', strtotime($date));   // 1 = Pazartesi ... 7 = Pazar

    // COALESCE(o.capacity, s.capacity): o güne özel kontenjan varsa onu, yoksa şablonu al.
    // İç sorgu: bu saat ve bu gün için alınmış (iptal edilmemiş) randevulardaki kişi toplamı.
    $stmt = db()->prepare(
        "SELECT s.id, s.start_time, s.end_time,
                COALESCE(o.capacity, s.capacity) AS capacity,
                (SELECT COALESCE(SUM(b.participants), 0)
                   FROM bookings b
                  WHERE b.booking_type = 'visit' AND b.slot_id = s.id
                    AND b.visit_date = ? AND b.status <> 'cancelled') AS booked
           FROM visit_slots s
           JOIN centers c ON c.id = s.center_id AND c.is_active = 1
      LEFT JOIN visit_slot_overrides o ON o.slot_id = s.id AND o.date = ?
          WHERE s.center_id = ? AND s.weekday = ? AND s.is_active = 1
       ORDER BY s.start_time, s.end_time"
    );
    $stmt->execute([$date, $date, $center_id, $weekday]);

    $slots = [];
    foreach ($stmt->fetchAll() as $row) {
        $capacity = (int) $row['capacity'];
        $booked   = (int) $row['booked'];
        $start    = substr($row['start_time'], 0, 5);   // "10:00:00" -> "10:00"
        $end      = substr($row['end_time'], 0, 5);
        $slots[] = [
            'id'         => (int) $row['id'],
            'start'      => $start,
            'end'        => $end,
            'label'      => $start . '-' . $end,
            'capacity'   => $capacity,
            'booked'     => $booked,
            'seats_left' => max(0, $capacity - $booked),
            'is_full'    => $capacity - $booked <= 0,
            'is_closed'  => $capacity === 0,
        ];
    }
    return $slots;
}

// Verilen tarih aralığıyla çakışan kapalı günler (takvim için).
// $center_id null ise tüm AKTİF merkezlerin kapalı günleri gelir.
// Her satır: id, center_id, center_slug, center_name (seçili dilde, yoksa İngilizce),
// date_from, date_to, note (herkese açık not; boş olabilir).
function closed_days_between(?int $center_id, string $from, string $to): array
{
    if (!valid_date($from) || !valid_date($to)) {
        return [];
    }
    // Çakışma kuralı: kapalılık aralığın bitişinden önce başlıyor VE başlangıcından sonra bitiyor.
    // (? IS NULL OR cd.center_id = ?): merkez verilmediyse filtre uygulanmaz.
    $stmt = db()->prepare(
        "SELECT cd.id, cd.center_id, c.slug AS center_slug,
                COALESCE(cl.name, ce.name) AS center_name,
                cd.date_from, cd.date_to, cd.note
           FROM closed_days cd
           JOIN centers c ON c.id = cd.center_id AND c.is_active = 1
           JOIN center_translations ce ON ce.center_id = c.id AND ce.lang = 'en'
      LEFT JOIN center_translations cl ON cl.center_id = c.id AND cl.lang = ?
          WHERE cd.date_from <= ? AND cd.date_to >= ?
            AND (? IS NULL OR cd.center_id = ?)
       ORDER BY cd.date_from, c.sort_order, c.id"
    );
    $stmt->execute([current_lang(), $to, $from, $center_id, $center_id]);
    return $stmt->fetchAll();
}

// ----------------------------------------------------------------------
// Panel yardımcıları (kapalı günler, ziyaret saatleri ve merkezler sayfaları)
// ----------------------------------------------------------------------

// Giriş yapmış kullanıcının yönetebildiği merkezler (id, name, is_active).
// Admin: hepsi (pasifler dahil). Editör: yalnızca kendi merkezi.
function managed_centers(): array
{
    // Güvenlik: editör için liste sunucuda kendi merkeziyle sınırlanır
    $scope = user_center_scope();
    $stmt = db()->prepare(
        "SELECT c.id, ce.name, c.is_active
           FROM centers c
           JOIN center_translations ce ON ce.center_id = c.id AND ce.lang = 'en'
          WHERE (? IS NULL OR c.id = ?)
       ORDER BY c.sort_order, c.id"
    );
    $stmt->execute([$scope, $scope]);
    return $stmt->fetchAll();
}

// Adresteki ?center=3 değerini okur. Geçerli değilse (yok, sayı değil, kullanıcının
// yönetemediği bir merkez) null döner. $centers: managed_centers() sonucu.
function selected_center_from_query(array $centers): ?int
{
    $v = $_GET['center'] ?? '';
    if (!is_string($v) || !preg_match('/^\d{1,9}$/', $v)) {
        return null;
    }
    $id = (int) $v;
    // Güvenlik: yalnızca kullanıcının yönetebildiği merkezler kabul edilir
    return in_array($id, array_map('intval', array_column($centers, 'id')), true) ? $id : null;
}
