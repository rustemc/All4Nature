<?php
// Başvuruları CSV (Excel'de açılan tablo dosyası) olarak indirir: /admin/bookings/export.
// Listedeki filtreler aynen uygulanır (ör. yalnızca yaklaşan ziyaretler). Editör yalnızca
// kendi merkezinin başvurularını indirir (sorguda sunucu tarafı kapsam).
// Ayırıcı noktalı virgül (;) ve başta UTF-8 BOM: Türkçe/Avrupa ayarlı Excel dosyayı
// sütunlara doğru böler ve ş, ğ, Gürcü harflerini bozmadan gösterir.

$me      = require_login();
$filters = booking_admin_filters(managed_centers());
[$from_where, $values] = booking_admin_where($filters);

$stmt = db()->prepare(BOOKING_ADMIN_SELECT . $from_where . ' ORDER BY booking_date, b.id');
$stmt->execute($values);

// KVKK: kimin ne zaman kaç kayıt indirdiği log'a yazılır (kişisel verinin kendisi yazılmaz)
app_log('INFO', 'Applications CSV exported by user #' . (int) $me['id']);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="all4nature-applications-' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");                       // UTF-8 BOM
$row = [
    at('bookings.csv_ref'), at('bookings.col_type'), at('bookings.col_for'), at('bookings.col_date'),
    at('common.center'), at('bookings.applicant'), at('bookings.phone'), at('bookings.email'),
    at('bookings.csv_country'), at('bookings.csv_city'), at('bookings.col_people'), at('bookings.notes'),
    at('bookings.col_status'), at('bookings.lang'), at('bookings.consent'), at('bookings.col_received'),
];
fputcsv($out, $row, ';', '"', '');
while ($b = $stmt->fetch()) {
    $row = [
        booking_ref((int) $b['id']),
        at($b['booking_type'] === 'visit' ? 'bookings.type_visit' : 'bookings.type_event'),
        booking_admin_what($b),
        booking_admin_when($b),
        $b['center_name'],
        $b['applicant_name'],
        $b['phone'],
        $b['email'] ?? '',
        $b['country'],
        $b['city'],
        (string) (int) $b['participants'],
        $b['notes'] ?? '',
        booking_status_label($b['status']),
        $b['lang'],
        $b['consent_at'],
        $b['created_at'],
    ];
    // Güvenlik: her hücre csv_safe()'ten geçer (Excel formül enjeksiyonu koruması)
    fputcsv($out, array_map('csv_safe', $row), ';', '"', '');
}
fclose($out);
