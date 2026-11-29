<?php
// Ziyaretçi başvuruları: etkinlik başvurusu ve merkez ziyaret randevusu.
// Formdan gelen bilgiyi doğrular, spam'e karşı korur, kontenjanı kontrol edip
// kaydı veritabanına yazar. E-postalar lib/mail.php'de gönderilir.
// Kişisel veri: yalnızca docs/kvkk.md'deki alanlar toplanır (en az veri ilkesi).

const BOOKING_MAX_PARTICIPANTS = 500;     // tek başvuruda en fazla kişi (yanlış yazımları yakalar)
const BOOKING_NOTES_MAX        = 2000;    // notlar alanı en fazla karakter
const BOOKING_RATE_MAX         = 5;       // aynı IP'den ...
const BOOKING_RATE_WINDOW      = 3600;    // ... bir saatte en fazla 5 başvuru (spam sınırı)
const VISIT_MAX_DAYS_AHEAD     = 365;     // ziyaret randevusu en fazla 1 yıl sonrası için

// Ziyaretçi formunun ortak alanları için boş değerler
function booking_empty_values(): array
{
    return [
        'applicant_name' => '', 'phone' => '', 'email' => '', 'country' => '', 'city' => '',
        'participants' => '', 'notes' => '', 'adult_confirmed' => false, 'consent' => false,
    ];
}

// Formdan gelen ortak alanları okur ve doğrular.
// Dönen: [$values, $errors]. $errors boşsa bilgiler kayda uygundur.
// Hata metinleri ziyaretçinin dilinde (lang/*.php).
function booking_read_form(): array
{
    $v = booking_empty_values();
    $v['applicant_name'] = booking_post('applicant_name');
    $v['phone']          = booking_post('phone');
    $v['email']          = booking_post('email');
    $v['country']        = booking_post('country');
    $v['city']           = booking_post('city');
    $v['participants']   = booking_post('participants');
    $v['notes']          = booking_post('notes', true);
    $v['adult_confirmed'] = isset($_POST['adult_confirmed']);
    $v['consent']         = isset($_POST['consent']);

    $errors = [];
    $len = function (string $s): int { return mb_strlen($s, 'UTF-8'); };

    if ($len($v['applicant_name']) < 2 || $len($v['applicant_name']) > 190) {
        $errors['applicant_name'] = t('book.err_name');
    }
    // Telefon: rakam, boşluk, +, -, ( ) ve nokta; en az 6 rakam
    if (!preg_match('/^[0-9 +().\-]{6,40}$/', $v['phone']) || preg_match_all('/[0-9]/', $v['phone']) < 6) {
        $errors['phone'] = t('book.err_phone');
    }
    if ($v['email'] !== '' && (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 190)) {
        $errors['email'] = t('book.err_email');
    }
    if ($len($v['country']) < 2 || $len($v['country']) > 80) {
        $errors['country'] = t('book.err_country');
    }
    if ($len($v['city']) < 2 || $len($v['city']) > 80) {
        $errors['city'] = t('book.err_city');
    }
    if (!preg_match('/^[0-9]{1,4}$/', $v['participants'])
        || (int) $v['participants'] < 1 || (int) $v['participants'] > BOOKING_MAX_PARTICIPANTS) {
        $errors['participants'] = t('book.err_participants', ['max' => BOOKING_MAX_PARTICIPANTS]);
    }
    if ($len($v['notes']) > BOOKING_NOTES_MAX) {
        $errors['notes'] = t('book.err_notes', ['max' => BOOKING_NOTES_MAX]);
    }
    if (!$v['adult_confirmed']) {
        $errors['adult_confirmed'] = t('book.err_adult');
    }
    if (!$v['consent']) {
        $errors['consent'] = t('book.err_consent');
    }
    return [$v, $errors];
}

// Formdan metin okur: geçersiz UTF-8 temizlenir, baştaki/sondaki boşluk atılır.
// Tek satırlık alanlarda satır sonları boşluğa çevrilir (e-posta başlığına vb. taşınmasın).
function booking_post(string $name, bool $multiline = false): string
{
    $v = $_POST[$name] ?? '';
    if (!is_string($v)) {
        return '';
    }
    $v = trim(clean_utf8($v));
    if (!$multiline) {
        $v = preg_replace('/\s+/u', ' ', $v) ?? '';
    }
    return $v;
}

// Canlı alan kontrolünün (booking.js) hata metinleri: formun data-live-messages özniteliğine
// JSON olarak konur. Metinler lang/ dosyalarından gelir (sunucudaki hata metinleriyle aynı).
function booking_live_messages(): string
{
    $m = [
        'name'            => t('book.err_name'),
        'phone'           => t('book.err_phone'),
        'email'           => t('book.err_email'),
        'country'         => t('book.err_country'),
        'city'            => t('book.err_city'),
        'participants'    => t('book.err_participants', ['max' => BOOKING_MAX_PARTICIPANTS]),
        'adult_confirmed' => t('book.err_adult'),
        'consent'         => t('book.err_consent'),
        'center'          => t('book.err_center'),
        'visit_date'      => t('book.err_date_range', ['min' => format_date(visit_date_min()), 'max' => format_date(visit_date_max())]),
    ];
    // e(): tırnak karakterleri öznitelikten taşıp sayfayı bozmasın (güvenlik)
    return e((string) json_encode($m, JSON_UNESCAPED_UNICODE));
}

// Spam kontrolü. Şimdilik gizli "honeypot" alanı: insanlar bu alanı görmez ve
// doldurmaz; otomatik formlar doldurur. Doluysa başvuru sessizce reddedilir.
// Cloudflare Turnstile sonradan eklenecekse kontrolü BU fonksiyona eklemek yeterli.
function booking_spam_check_passed(): bool
{
    $trap = $_POST['website'] ?? '';
    return is_string($trap) && $trap === '';
}

// Aynı IP'den çok sık başvuru var mı? (IP'nin kendisi saklanmaz, yalnızca özeti; bkz. ip_hash)
function booking_rate_limited(): bool
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM rate_limits
          WHERE ip_hash = ? AND action = 'booking' AND created_at > (NOW() - INTERVAL ? SECOND)"
    );
    $stmt->execute([ip_hash(), BOOKING_RATE_WINDOW]);
    return (int) $stmt->fetchColumn() >= BOOKING_RATE_MAX;
}

// Bir başvuru denemesini hız sınırı tablosuna yazar; eski satırları temizler.
function booking_rate_record(): void
{
    db()->prepare("INSERT INTO rate_limits (ip_hash, action) VALUES (?, 'booking')")->execute([ip_hash()]);
    // 1 günden eski kayıtlar gereksiz: tablo büyümesin
    db()->prepare('DELETE FROM rate_limits WHERE created_at < (NOW() - INTERVAL 1 DAY)')->execute();
}

// Etkinlik başvurusunu kaydeder. Kontenjan, kaydın yazıldığı anda yeniden kontrol edilir:
// iki kişi aynı anda son yere başvurursa ikisi birden kabul edilmesin diye etkinlik satırı
// kilitlenir (SELECT ... FOR UPDATE: işlem bitene kadar başka başvuru bu satırı bekler).
// Dönen: ['id' => yeni kayıt numarası] veya ['error' => 'full' | 'closed' | 'too_many', 'seats_left' => n]
function booking_create_event(array $event, array $v): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('SELECT id FROM events WHERE id = ? FOR UPDATE')->execute([$event['id']]);
        $fresh = get_event((int) $event['id']);
        $state = $fresh === null ? 'closed' : event_booking_state($fresh);
        if ($state !== 'open') {
            $pdo->rollBack();
            return ['error' => $state === 'full' ? 'full' : 'closed'];
        }
        $left = event_seats_left($fresh);
        if ($left !== null && (int) $v['participants'] > $left) {
            $pdo->rollBack();
            return ['error' => 'too_many', 'seats_left' => $left];
        }
        $id = booking_insert([
            'booking_type' => 'event',
            'center_id'    => (int) $fresh['center_id'],
            'event_id'     => (int) $fresh['id'],
            'visit_date'   => null,
            'slot_id'      => null,
            'slot_label'   => null,
        ], $v);
        $pdo->commit();
        return ['id' => $id];
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

// Ziyaret randevusunu kaydeder. Saat diliminin satırı kilitlenir, o günkü boş yer
// kilit altında yeniden hesaplanır (etkinlikteki ile aynı sebep).
// Dönen: ['id' => n] veya ['error' => 'slot' | 'full' | 'too_many', 'seats_left' => n]
function booking_create_visit(int $center_id, string $date, int $slot_id, array $v): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('SELECT id FROM visit_slots WHERE id = ? AND center_id = ? FOR UPDATE')
            ->execute([$slot_id, $center_id]);
        $slot = null;
        foreach (visit_slots_for_date($center_id, $date) as $s) {
            if ($s['id'] === $slot_id) {
                $slot = $s;
            }
        }
        if ($slot === null || $slot['is_closed']) {
            $pdo->rollBack();
            return ['error' => 'slot'];
        }
        if ($slot['is_full']) {
            $pdo->rollBack();
            return ['error' => 'full'];
        }
        if ((int) $v['participants'] > $slot['seats_left']) {
            $pdo->rollBack();
            return ['error' => 'too_many', 'seats_left' => $slot['seats_left']];
        }
        $id = booking_insert([
            'booking_type' => 'visit',
            'center_id'    => $center_id,
            'event_id'     => null,
            'visit_date'   => $date,
            'slot_id'      => $slot_id,
            'slot_label'   => $slot['label'],   // saat sonradan değişse de başvurudaki saat kalır
        ], $v);
        $pdo->commit();
        return ['id' => $id];
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

// bookings tablosuna tek satır yazar (yalnızca prepared statement)
function booking_insert(array $where, array $v): int
{
    $stmt = db()->prepare(
        'INSERT INTO bookings (booking_type, center_id, event_id, visit_date, slot_id, slot_label,
                               applicant_name, phone, email, country, city, participants, notes,
                               adult_confirmed, consent_at, lang, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), ?, \'new\')'
    );
    $stmt->execute([
        $where['booking_type'], $where['center_id'], $where['event_id'], $where['visit_date'],
        $where['slot_id'], $where['slot_label'],
        $v['applicant_name'], $v['phone'], $v['email'] !== '' ? $v['email'] : null,
        $v['country'], $v['city'], (int) $v['participants'], $v['notes'] !== '' ? $v['notes'] : null,
        current_lang(),
    ]);
    return (int) db()->lastInsertId();
}

// Başvuru numarası: ziyaretçiye ve e-postaya yazılır, panelde de aynısı görünür. Ör. A4N-00042
function booking_ref(int $id): string
{
    return 'A4N-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
}

// "Teşekkürler" sayfasında ve onay e-postasında gösterilen özet.
// $what: etkinlik adı veya "Center visit"; $when: tarih (ve saat) metni; $center: merkez satırı
// (get_centers() / get_center_by_slug() biçiminde). Yalnızca başvuranın kendi girdiği bilgiler.
// Dönen: ['ref', 'rows' => [[etiket, değer], ...], 'contact' => merkezin kurumsal iletişimi,
//         'email' => başvuranın e-postası (yoksa ''), 'center_slug']
function booking_summary(int $id, string $what, array $center, string $when, array $v): array
{
    $rows = [
        [t('book.sum_ref'), booking_ref($id)],
        [t('book.sum_what'), $what],
        [t('book.sum_center'), $center['name']],
        [t('book.sum_date'), $when],
        [t('book.f_participants'), (string) (int) $v['participants']],
        [t('book.f_name'), $v['applicant_name']],
        [t('book.f_phone'), $v['phone']],
    ];
    if ($v['email'] !== '') {
        $rows[] = [t('book.f_email'), $v['email']];
    }
    // Merkezin kurumsal telefonu/e-postası (kişi adı yok)
    $contact = trim(($center['phone'] ?? '') . "\n" . ($center['email'] ?? ''));
    return [
        'ref'         => booking_ref($id),
        'rows'        => $rows,
        'contact'     => $contact,
        'email'       => $v['email'],
        'center_slug' => $center['slug'],
    ];
}

// Başarılı başvurudan sonraki ortak adımlar: hız sınırına yaz, personele bildirim,
// başvurana onay e-postası, "teşekkürler" özetini oturuma koy.
// E-posta gönderilemese bile başvuru kayıtlıdır (send_mail hata fırlatmaz).
function booking_after_save(int $id, int $center_id, string $type, array $summary): void
{
    booking_rate_record();
    booking_notify_staff($id, $center_id, $type);
    if ($summary['email'] !== '') {
        booking_send_confirmation($summary['email'], $summary);
    }
    booking_set_thanks($summary);
}

// Formun ortak bir metin alanını basar: etiket, alan, hata metni.
// Hata varsa alan kırmızı çerçeveli olur ve ekran okuyucu hatayı alanla birlikte okur
// (aria-invalid + aria-describedby). $attrs: ek HTML özellikleri (yalnızca koddan gelir).
function booking_field(string $name, string $label, array $values, array $errors, string $type = 'text',
                       bool $required = true, string $attrs = '', string $help = ''): string
{
    $id  = 'f-' . $name;
    $err = $errors[$name] ?? null;
    $described = [];
    if ($help !== '') {
        $described[] = $id . '-help';
    }
    if ($err !== null) {
        $described[] = $name . '-error';
    }
    $html = '<label class="form-label" for="' . $id . '">' . e($label)
        . ($required ? ' <span class="req" aria-hidden="true">*</span>' : '') . '</label>';
    $common = ' id="' . $id . '" name="' . e($name) . '"'
        . ($required ? ' required' : '')
        . ($err !== null ? ' aria-invalid="true"' : '')
        . ($described ? ' aria-describedby="' . implode(' ', $described) . '"' : '')
        . ($attrs !== '' ? ' ' . $attrs : '');
    $cls = 'form-control' . ($err !== null ? ' is-invalid' : '');
    if ($type === 'textarea') {
        $html .= '<textarea class="' . $cls . '"' . $common . ' rows="4">' . e($values[$name]) . '</textarea>';
    } else {
        $html .= '<input type="' . e($type) . '" class="' . $cls . '"' . $common . ' value="' . e($values[$name]) . '">';
    }
    if ($help !== '') {
        $html .= '<div class="form-text" id="' . $id . '-help">' . e($help) . '</div>';
    }
    return $html . field_error($errors, $name);
}

// Ziyaret formunda seçilebilecek en erken ve en geç tarih
function visit_date_min(): string
{
    return date('Y-m-d', strtotime('+1 day'));       // en erken yarın (aynı gün randevu yok)
}
function visit_date_max(): string
{
    return date('Y-m-d', strtotime('+' . VISIT_MAX_DAYS_AHEAD . ' days'));
}

// Ziyaret formundaki saat seçenekleri: hem sayfa (JS kapalıyken) hem visit/slots adresi
// (JS açıkken, tarih seçilince anında) bunu kullanır; metinler tek yerden gelir.
// Dönen: ['message' => açıklama veya '', 'days' => "Visiting days: ..." veya '',
//         'slots' => [['id', 'label', 'text', 'disabled'], ...]]
function visit_slot_choices(?array $center, string $date): array
{
    $out = ['message' => '', 'days' => '', 'slots' => []];
    if ($center === null || !valid_date($date)) {
        $out['message'] = t('book.visit_choose');
        return $out;
    }
    $weekdays = center_visit_weekdays((int) $center['id']);
    if (!$weekdays) {
        $out['message'] = t('book.visit_none');
        return $out;
    }
    $out['days'] = t('book.visit_days', ['days' => implode(', ', array_map(function ($d) {
        return t('weekday.' . $d);
    }, $weekdays))]);
    if ($date < visit_date_min() || $date > visit_date_max()) {
        $out['message'] = t('book.err_date_range', ['min' => format_date(visit_date_min()), 'max' => format_date(visit_date_max())]);
        return $out;
    }
    foreach (visit_slots_for_date((int) $center['id'], $date) as $slot) {
        if ($slot['is_closed']) {
            continue;                                 // o gün bu saat kapatılmış: hiç gösterme
        }
        $out['slots'][] = [
            'id'       => $slot['id'],
            'label'    => $slot['label'],
            'text'     => $slot['is_full'] ? t('book.slot_full') : t('book.slot_left', ['n' => $slot['seats_left']]),
            'disabled' => $slot['is_full'],
        ];
    }
    if (!$out['slots']) {
        $out['message'] = t('book.no_slots');
    }
    return $out;
}

// Başvurudan sonraki "teşekkürler" sayfasında gösterilecek özet. Oturumda bir kez
// saklanır; sayfa yenilenirse veya başka sekmede açılırsa tekrar gösterilmez.
function booking_set_thanks(array $summary): void
{
    $_SESSION['booking_thanks'] = $summary;
}
function booking_take_thanks(): ?array
{
    $s = $_SESSION['booking_thanks'] ?? null;
    unset($_SESSION['booking_thanks']);
    return is_array($s) ? $s : null;
}
