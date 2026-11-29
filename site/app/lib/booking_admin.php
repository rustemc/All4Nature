<?php
// Paneldeki başvuru (Applications) sayfalarının ortak araçları: liste filtreleri, filtrelerin
// SQL koşulu, durum adları ve silme (silme kaydıyla birlikte).
// Güvenlik: merkez editörü yalnızca KENDİ merkezinin başvurularını görür; bu kural her
// sorguda sunucuda uygulanır (user_center_scope()).

const BOOKING_STATUSES = ['new', 'read', 'processed', 'cancelled'];

// Denetim arşivindeki başvuru (iletişim bilgileri silinmiş) için gri rozet; değilse boş
function booking_archived_badge(array $b): string
{
    if (empty($b['archived_at'])) {
        return '';
    }
    return '<span class="badge text-bg-light border" title="' . e(at('bookings.archived_help')) . '">'
        . e(at('bookings.archived')) . '</span>';
}

// Paneldeki durum adları ve rozet renkleri (Bootstrap sınıfları)
function booking_status_label(string $status): string
{
    return at('bookings.status_' . $status);
}
function booking_status_badge(string $status): string
{
    $classes = [
        'new'       => 'text-bg-warning',
        'read'      => 'text-bg-light border',
        'processed' => 'text-bg-success',
        'cancelled' => 'text-bg-secondary',
    ];
    return '<span class="badge ' . ($classes[$status] ?? 'text-bg-light') . '">' . e(booking_status_label($status)) . '</span>';
}

// Adresteki filtreleri okur ve doğrular (?status=new&type=visit&center=3&when=upcoming&q=okul).
// Geçersiz değerler yok sayılır. $centers: managed_centers() (admin merkez filtresi için).
function booking_admin_filters(array $centers): array
{
    $get = function (string $name): string {
        $v = $_GET[$name] ?? '';
        return is_string($v) ? trim(clean_utf8($v)) : '';
    };
    $status = $get('status');
    $type   = $get('type');
    $when   = $get('when');
    return [
        'status' => in_array($status, BOOKING_STATUSES, true) ? $status : '',
        'type'   => in_array($type, ['event', 'visit'], true) ? $type : '',
        'when'   => in_array($when, ['upcoming', 'past'], true) ? $when : '',
        'center' => user_center_scope() === null ? selected_center_from_query($centers) : null,
        'q'      => mb_substr($get('q'), 0, 100),
    ];
}

// Sayfa linkleri ve CSV linki için: boş olmayan filtreler
function booking_admin_query(array $f): array
{
    return array_filter($f, function ($v) {
        return $v !== '' && $v !== null;
    });
}

// Liste, sayım ve CSV sorgularının ortak FROM + WHERE kısmı ve "?" değerleri.
// SQL metni sabittir; filtre değerleri yalnızca "?" ile gönderilir.
// "(? = '' OR ...)": filtre boşsa koşul her zaman doğru olur.
// Başvurunun tarihi: ziyarette visit_date, etkinlikte etkinliğin başlangıç günü.
function booking_admin_where(array $f): array
{
    $sql = "
      FROM bookings b
 LEFT JOIN events ev ON ev.id = b.event_id
 LEFT JOIN event_translations et ON et.event_id = b.event_id AND et.lang = 'en'
      JOIN center_translations ct ON ct.center_id = b.center_id AND ct.lang = 'en'
     WHERE (? IS NULL OR b.center_id = ?)
       AND (? IS NULL OR b.center_id = ?)
       AND (? = '' OR b.status = ?)
       AND (? = '' OR b.booking_type = ?)
       AND (? = ''
            OR (? = 'upcoming' AND COALESCE(b.visit_date, ev.start_date) >= ?)
            OR (? = 'past' AND COALESCE(b.visit_date, ev.start_date) < ?))
       AND (? = '' OR b.applicant_name LIKE ? OR b.phone LIKE ? OR b.email LIKE ?)";

    $scope = user_center_scope();       // Güvenlik: editör için her zaman kendi merkezi
    $today = date('Y-m-d');
    // LIKE içindeki % ve _ işaretleri "her şey" anlamına gelir; aranan metindekiler kaçırılır
    $like  = '%' . addcslashes($f['q'], '%_\\') . '%';
    $values = [
        $scope, $scope,
        $f['center'], $f['center'],
        $f['status'], $f['status'],
        $f['type'], $f['type'],
        $f['when'], $f['when'], $today, $f['when'], $today,
        $f['q'], $like, $like, $like,
    ];
    return [$sql, $values];
}

// Liste ve CSV'de gösterilen sütunlar (ortak SELECT)
const BOOKING_ADMIN_SELECT = "
    SELECT b.id, b.booking_type, b.center_id, b.event_id, b.visit_date, b.slot_label,
           b.applicant_name, b.phone, b.email, b.country, b.city, b.participants, b.notes,
           b.status, b.lang, b.consent_at, b.created_at, b.archived_at,
           et.title AS event_title, ev.start_date AS event_start, ev.end_date AS event_end,
           ev.start_time AS event_time, ct.name AS center_name,
           COALESCE(b.visit_date, ev.start_date) AS booking_date";

// Başvurunun "ne için" metni: etkinlik adı veya "Center visit"
function booking_admin_what(array $b): string
{
    if ($b['booking_type'] === 'visit') {
        return at('bookings.visit');
    }
    return $b['event_title'] ?? at('bookings.event_deleted');
}

// Başvurunun tarihi (ve saati) panelde: "5 Dec 2026, 10:00-12:00"
function booking_admin_when(array $b): string
{
    if ($b['booking_type'] === 'visit') {
        return admin_date($b['visit_date']) . ($b['slot_label'] ? ', ' . $b['slot_label'] : '');
    }
    if ($b['event_start'] === null) {
        return '—';
    }
    $text = admin_date($b['event_start']);
    if ($b['event_end'] !== null && $b['event_end'] !== $b['event_start']) {
        $text .= ' – ' . admin_date($b['event_end']);
    }
    return $text . ($b['event_time'] !== null ? ', ' . format_time($b['event_time']) : '');
}

// Bir başvurunun durumunu değiştirir. Durum GERÇEKTEN değiştiyse ve yeni durum
// "Confirmed" (processed) veya "Cancelled" ise başvurana e-posta gider (başvurduğu dilde).
// Aynı durumla tekrar kaydetmek e-postayı TEKRAR göndermez: UPDATE yalnızca durum farklıysa
// bir satırı değiştirir ("status <> ?"); iki personel aynı anda kaydetse bile e-postayı
// yalnızca satırı gerçekten değiştiren gönderir.
// Güvenlik: merkez koşulu burada da uygulanır; editör başka merkezin başvurusunu değiştiremez.
// Dönen: 'unchanged' (değişmedi / bulunamadı), 'changed' (değişti, e-posta gerekmedi veya
//        başvuranın e-postası yok), 'mailed' (değişti, e-posta gitti), 'mail_failed'.
function booking_change_status(int $id, string $status): string
{
    if (!in_array($status, BOOKING_STATUSES, true)) {
        return 'unchanged';
    }
    $scope = user_center_scope();
    $stmt = db()->prepare('UPDATE bookings SET status = ? WHERE id = ? AND status <> ? AND (? IS NULL OR center_id = ?)');
    $stmt->execute([$status, $id, $status, $scope, $scope]);
    if ($stmt->rowCount() !== 1) {
        return 'unchanged';
    }
    $sent = booking_send_status_mail($id, $status);
    if ($sent === null) {
        return 'changed';
    }
    return $sent ? 'mailed' : 'mail_failed';
}

// Seçilen başvuruları siler ve kişisel veri içermeyen bir silme kaydı (purge_log) yazar.
// Güvenlik: merkez koşulu DELETE'te de uygulanır; editör başka merkezin kaydını silemez.
// Dönen: silinen kayıt sayısı.
function booking_delete_ids(array $ids, array $me): int
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), function ($id) {
        return $id > 0;
    })));
    if (!$ids || count($ids) > 500) {
        return 0;
    }
    $scope = user_center_scope();
    // "?, ?, ?" listesi yalnızca sayıya göre üretilir; değerler yine "?" ile gönderilir
    $marks = implode(', ', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("DELETE FROM bookings WHERE id IN ($marks) AND (? IS NULL OR center_id = ?)");
    $stmt->execute(array_merge($ids, [$scope, $scope]));
    $count = $stmt->rowCount();
    if ($count > 0) {
        // KVKK: silme kaydı tutulur (3 yıl); içinde ad, telefon vb. yok, yalnızca sayı ve kim sildi
        db()->prepare('INSERT INTO purge_log (run_by, deleted_count, rule) VALUES (?, ?, ?)')
            ->execute([$me['username'], $count, 'Manual delete in the panel (Applications)']);
    }
    return $count;
}

// CSV hücresi: Excel'de formül olarak çalışabilecek değerler (= + - @ ile başlayan)
// başına ' konarak düz metne çevrilir (CSV/formül enjeksiyonu koruması).
function csv_safe($value): string
{
    $value = (string) $value;
    if ($value !== '' && strpos("=+-@\t\r", $value[0]) !== false) {
        return "'" . $value;
    }
    return $value;
}

// Panelde menü rozeti ve pano için: kullanıcının görebildiği yeni (açılmamış) başvuru sayısı
function booking_new_count(): int
{
    $scope = user_center_scope();
    $stmt = db()->prepare("SELECT COUNT(*) FROM bookings WHERE status = 'new' AND (? IS NULL OR center_id = ?)");
    $stmt->execute([$scope, $scope]);
    return (int) $stmt->fetchColumn();
}
