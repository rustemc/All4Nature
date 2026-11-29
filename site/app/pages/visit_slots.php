<?php
// visit/slots?center=mtirala&date=2026-12-05 -> o günün ziyaret saatleri (JSON).
// Ziyaret formundaki JS (booking.js) tarih seçilince bunu çağırır. Yalnızca OKUMA;
// kişisel veri yok. Metinler ziyaretçinin dilinde, sunucuda hazırlanır.

$center = null;
$slug = $_GET['center'] ?? '';
if (is_string($slug) && preg_match('/^[a-z0-9-]{1,60}$/', $slug)) {
    $center = get_center_by_slug($slug);
}
$date = is_string($_GET['date'] ?? null) ? $_GET['date'] : '';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');                    // boş yer sayısı her an değişebilir
// JSON_HEX_*: metin içindeki < > & ' " karakterleri kodlanır (sayfaya güvenle konabilsin)
echo json_encode(visit_slot_choices($center, $date),
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
