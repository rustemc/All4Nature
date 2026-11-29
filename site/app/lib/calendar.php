<?php
// Ziyaretçi takvimi için veritabanı sorguları (yalnızca OKUMA): etkinlikler,
// etkinlik türleri, kapalı günler ve bir etkinliğin başvuru durumu
// ("Applications open", "Full" ...). Metinler seçilen dilde, yoksa İngilizce gelir.

// Etkinlik sorgularının ortak SELECT kısmı.
// COALESCE = ilk boş olmayan değer: önce seçilen dil (loc), yoksa İngilizce (en).
// NULLIF(x, '') boş metni NULL yapar; böylece boş bırakılmış çeviri de İngilizceye düşer.
// title_lang / description_lang: metnin hangi dilden geldiği ('en' = İngilizce yedek).
// Sayfada lang_attr() ile lang="en" yazılır ki ekran okuyucu metni doğru telaffuz etsin.
// seats_taken: bu etkinliğe gelen, iptal edilmemiş başvuruların katılımcı toplamı.
// Sorgudaki dört "?" sırasıyla: etkinlik dili, tür dili, merkez dili (hepsi current_lang()).
const EVENT_SELECT = "
    SELECT ev.id, ev.center_id, ev.event_type_id, ev.start_date, ev.end_date, ev.start_time,
           ev.duration_text, ev.capacity, ev.booking_open, ev.booking_from, ev.booking_until, ev.status,
           COALESCE(NULLIF(loc.title, ''), en.title)              AS title,
           COALESCE(NULLIF(loc.description, ''), en.description)  AS description,
           IF(NULLIF(loc.title, '') IS NULL, 'en', loc.lang)       AS title_lang,
           IF(NULLIF(loc.description, '') IS NULL, 'en', loc.lang) AS description_lang,
           COALESCE(NULLIF(tl.name, ''), te.name)                 AS type_name,
           COALESCE(NULLIF(cl.name, ''), ce.name)                 AS center_name,
           c.slug AS center_slug, c.country AS center_country,
           (SELECT COALESCE(SUM(b.participants), 0)
              FROM bookings b
             WHERE b.event_id = ev.id AND b.booking_type = 'event' AND b.status <> 'cancelled') AS seats_taken
      FROM events ev
      JOIN centers c                    ON c.id = ev.center_id AND c.is_active = 1
      JOIN event_translations en        ON en.event_id = ev.id AND en.lang = 'en'
 LEFT JOIN event_translations loc       ON loc.event_id = ev.id AND loc.lang = ?
      JOIN event_type_translations te   ON te.event_type_id = ev.event_type_id AND te.lang = 'en'
 LEFT JOIN event_type_translations tl   ON tl.event_type_id = ev.event_type_id AND tl.lang = ?
      JOIN center_translations ce       ON ce.center_id = c.id AND ce.lang = 'en'
 LEFT JOIN center_translations cl       ON cl.center_id = c.id AND cl.lang = ?
";

// Bugünün tarihi "2026-12-05" biçiminde (tek yerden, test etmesi kolay olsun)
function calendar_today(): string
{
    return date('Y-m-d');
}

// Verilen tarih aralığıyla ÇAKIŞAN etkinlikler (ör. ayın 28'inde başlayıp
// ertesi ayın 2'sinde biten kamp iki ayda da görünür). Yalnızca aktif merkezler.
// $center_id / $type_id null ise o filtre uygulanmaz. Durumu ne olursa olsun
// (iptal, tamamlandı) tüm etkinlikler döner; durum "status" alanındadır.
function calendar_events(string $from, string $to, ?int $center_id = null, ?int $type_id = null): array
{
    $lang = current_lang();
    // "(? IS NULL OR ...)": filtre boşsa koşul her zaman doğru olur. Böylece SQL
    // metnine hiçbir değişken eklenmeden isteğe bağlı filtre yapılabiliyor.
    $sql = EVENT_SELECT . '
        WHERE ev.start_date <= ? AND ev.end_date >= ?
          AND (? IS NULL OR ev.center_id = ?)
          AND (? IS NULL OR ev.event_type_id = ?)
     ORDER BY ev.start_date, ev.start_time, ev.id';
    $stmt = db()->prepare($sql);
    $stmt->execute([$lang, $lang, $lang, $to, $from, $center_id, $center_id, $type_id, $type_id]);
    return $stmt->fetchAll();
}

// Yaklaşan (bitmemiş) etkinlikler; ana sayfa ve merkez sayfası için.
// İptal edilen etkinlikler burada gösterilmez (takvimde ise "Cancelled" etiketiyle görünür).
function calendar_upcoming_events(?int $center_id, int $limit): array
{
    $lang = current_lang();
    $sql = EVENT_SELECT . "
        WHERE ev.end_date >= ? AND ev.status <> 'cancelled'
          AND (? IS NULL OR ev.center_id = ?)
     ORDER BY ev.start_date, ev.start_time, ev.id
        LIMIT ?";
    $stmt = db()->prepare($sql);
    $stmt->bindValue(1, $lang);
    $stmt->bindValue(2, $lang);
    $stmt->bindValue(3, $lang);
    $stmt->bindValue(4, calendar_today());
    $stmt->bindValue(5, $center_id, $center_id === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(6, $center_id, $center_id === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(7, $limit, PDO::PARAM_INT);   // LIMIT sayı olmak zorunda
    $stmt->execute();
    return $stmt->fetchAll();
}

// Tek etkinlik (detay sayfası). Bulunamazsa veya merkezi pasifse null.
function get_event(int $id): ?array
{
    $lang = current_lang();
    $stmt = db()->prepare(EVENT_SELECT . ' WHERE ev.id = ?');
    $stmt->execute([$lang, $lang, $lang, $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

// Aktif etkinlik türleri (filtre listesi için), seçilen dilde adıyla
function calendar_event_types(): array
{
    $stmt = db()->prepare("
        SELECT t.id, COALESCE(NULLIF(tl.name, ''), te.name) AS name
          FROM event_types t
          JOIN event_type_translations te ON te.event_type_id = t.id AND te.lang = 'en'
     LEFT JOIN event_type_translations tl ON tl.event_type_id = t.id AND tl.lang = ?
         WHERE t.is_active = 1
      ORDER BY t.sort_order, t.id");
    $stmt->execute([current_lang()]);
    return $stmt->fetchAll();
}

// Boş kontenjan. null = kontenjan girilmemiş (sınırsız).
function event_seats_left(array $event): ?int
{
    if ($event['capacity'] === null || $event['capacity'] === '') {
        return null;
    }
    $taken = isset($event['seats_taken']) ? (int) $event['seats_taken'] : event_seats_taken((int) $event['id']);
    return max(0, (int) $event['capacity'] - $taken);
}

// Bir etkinliğe gelen (iptal edilmemiş) başvuruların katılımcı toplamı
function event_seats_taken(int $event_id): int
{
    $stmt = db()->prepare("
        SELECT COALESCE(SUM(participants), 0)
          FROM bookings
         WHERE event_id = ? AND booking_type = 'event' AND status <> 'cancelled'");
    $stmt->execute([$event_id]);
    return (int) $stmt->fetchColumn();
}

// Etkinliğin başvuru durumu. Dönen değerler:
//  'cancelled' iptal edildi        'completed' tamamlandı / tarihi geçti
//  'full'      kontenjan doldu     'not_yet'   başvurular ileri bir tarihte açılacak
//  'closed'    başvuru kapalı      'open'      başvuru yapılabilir
// Sıra önemli: yukarıdaki kural tutarsa aşağıdakilere bakılmaz.
function event_booking_state(array $event): string
{
    $today = calendar_today();

    if ($event['status'] === 'cancelled') {
        return 'cancelled';
    }
    if ($event['status'] === 'completed' || $event['end_date'] < $today) {
        return 'completed';
    }
    if ($event['start_date'] <= $today) {
        return 'closed';                 // etkinlik başladı: artık başvuru alınmaz
    }
    $seats_left = event_seats_left($event);
    if ($seats_left !== null && $seats_left <= 0) {
        return 'full';                   // sahibinin isteği: kontenjan dolunca otomatik "Full"
    }
    if ((int) $event['booking_open'] !== 1) {
        return 'closed';
    }
    if (!empty($event['booking_from']) && $today < $event['booking_from']) {
        return 'not_yet';
    }
    if (!empty($event['booking_until']) && $today > $event['booking_until']) {
        return 'closed';
    }
    return 'open';
}

// Kapalı günler takvimde lib/visits.php içindeki closed_days_between() ile okunur
// (ziyaret randevusu da aynı fonksiyonu kullanır; sorgu tek yerde kalsın diye).

// Aynı merkezin çakışan veya art arda gelen kapalılık kayıtlarını tek kayıtta birleştirir.
// Örnek: "14-18 Aralık" ve "16-20 Aralık" -> "14-20 Aralık". Böylece takvimde aynı merkez
// bir günde iki kez yazılmaz. Notlar "; " ile birleştirilir.
// $closed, date_from'a göre sıralı olmalı (closed_days_between() öyle döndürür).
function merge_closed_days(array $closed): array
{
    $result = [];
    $last_of_center = [];    // merkez no => o merkezin $result içindeki son kaydının sırası
    foreach ($closed as $cd) {
        $cid = (int) $cd['center_id'];
        if (isset($last_of_center[$cid])) {
            $i = $last_of_center[$cid];
            $day_after_prev = date('Y-m-d', strtotime($result[$i]['date_to'] . ' +1 day'));
            if ($cd['date_from'] <= $day_after_prev) {
                // Önceki kaydın devamı: bitişi uzat, notu ekle, yeni kayıt açma
                if ($cd['date_to'] > $result[$i]['date_to']) {
                    $result[$i]['date_to'] = $cd['date_to'];
                }
                if (!empty($cd['note']) && $cd['note'] !== $result[$i]['note']) {
                    $result[$i]['note'] = empty($result[$i]['note']) ? $cd['note'] : $result[$i]['note'] . '; ' . $cd['note'];
                }
                continue;
            }
        }
        $result[] = $cd;
        $last_of_center[$cid] = count($result) - 1;
    }
    return $result;
}

// Tarih aralığını okunur yazar:
//  aynı gün: "5 December 2026"   aynı ay: "5–7 December 2026"
//  farklı ay: "28 December 2026 – 1 January 2027"
function format_date_range(string $from, string $to): string
{
    if ($from === $to) {
        return format_date($from);
    }
    if (substr($from, 0, 7) === substr($to, 0, 7)) {
        return (int) substr($from, 8, 2) . '–' . format_date($to);
    }
    return format_date($from) . ' – ' . format_date($to);
}

// Başvuru durumunun ziyaretçiye görünen metni (ör. "Applications open", "Opens on 1 December 2026")
function booking_state_label(string $state, array $event): string
{
    if ($state === 'not_yet') {
        return t('calendar.state_not_yet', ['date' => format_date((string) $event['booking_from'])]);
    }
    return t('calendar.state_' . $state);
}

// Takvim sayfasının adresi; filtreler ve görünüm adreste (?month=2026-12&center=mtirala)
// taşınır ki ay değiştirince seçimler kaybolmasın. Boş değerler adrese yazılmaz.
// http_build_query değerleri adres için güvenli hale getirir (kodlar).
function calendar_url(array $query): string
{
    $query = array_filter($query, function ($v) {
        return $v !== null && $v !== '';
    });
    return url('calendar') . ($query ? '?' . http_build_query($query) : '');
}

// Başvuru durumunun ziyaretçiye açıklaması ("How to apply" kutusu ve başvuru sayfası için)
function booking_state_text(string $state, array $event): string
{
    switch ($state) {
        case 'open':
            return t('calendar.apply_open');
        case 'full':
            return t('calendar.apply_full');
        case 'not_yet':
            return t('calendar.apply_not_yet', ['date' => format_date((string) $event['booking_from'])]);
        case 'completed':
            return t('calendar.apply_completed');
        case 'cancelled':
            return t('calendar.apply_cancelled');
        default:
            return t('calendar.apply_closed');
    }
}
