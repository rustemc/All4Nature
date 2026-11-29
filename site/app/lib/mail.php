<?php
// E-posta gönderimi. Gönderim PHP'nin mail() fonksiyonuyla DEĞİL, SMTP üzerinden
// PHPMailer ile yapılır (lib/PHPMailer). Ayarlar yalnızca config.php 'mail' bölümünde.
// MAIL_MODE: 'log' = gerçek gönderim yok, logs/mail.log dosyasına yazılır (geliştirme);
//            'smtp' = gerçek gönderim (canlı site).

use PHPMailer\PHPMailer\PHPMailer;

// Bir e-posta gönderir. $to: alıcı adresleri. $html: HTML gövde, $text: düz metin gövde
// (HTML göstermeyen e-posta programları için).
// Başarılıysa true. Hata olursa false döner ve ayrıntı logs/app.log'a yazılır; böylece
// e-posta sunucusu çalışmasa bile ziyaretçinin başvurusu kaybolmaz, hata sayfası görmez.
function send_mail(array $to, string $subject, string $html, string $text): bool
{
    $to = array_values(array_unique(array_filter($to, function ($a) {
        return is_string($a) && filter_var($a, FILTER_VALIDATE_EMAIL);
    })));
    if (!$to) {
        return false;
    }

    if (config('mail.mode', 'log') !== 'smtp') {
        // Geliştirme: gerçek gönderim yok. Dosyaya yazılan metin, gönderilecek e-postanın aynısı.
        $line = str_repeat('=', 70) . PHP_EOL
            . 'Date:    ' . date('Y-m-d H:i:s') . PHP_EOL
            . 'To:      ' . implode(', ', $to) . PHP_EOL
            . 'Subject: ' . $subject . PHP_EOL . PHP_EOL
            . $text . PHP_EOL;
        return @file_put_contents(LOG_DIR . '/mail.log', $line, FILE_APPEND | LOCK_EX) !== false;
    }

    // PHPMailer yalnızca gerçekten e-posta gönderilecekken yüklenir (her sayfada değil)
    require_once APP_DIR . '/lib/PHPMailer/Exception.php';
    require_once APP_DIR . '/lib/PHPMailer/PHPMailer.php';
    require_once APP_DIR . '/lib/PHPMailer/SMTP.php';

    try {
        $mail = new PHPMailer(true);                     // true: hata olunca istisna (exception) fırlat
        $mail->isSMTP();
        $mail->Host       = (string) config('mail.host');
        $mail->Port       = (int) config('mail.port', 587);
        $mail->SMTPAuth   = config('mail.user', '') !== '';
        $mail->Username   = (string) config('mail.user', '');
        $mail->Password   = (string) config('mail.pass', '');
        // Şifreli bağlantı: 465 numaralı port doğrudan SSL, diğerleri (587) STARTTLS kullanır
        $mail->SMTPSecure = $mail->Port === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet    = PHPMailer::CHARSET_UTF8;     // Türkçe, Gürcüce harfler bozulmasın
        $mail->Timeout    = 15;                          // sunucu cevap vermezse ziyaretçi uzun beklemesin
        $mail->setFrom((string) config('mail.from'), (string) config('mail.from_name', 'All4Nature'));
        foreach ($to as $address) {
            $mail->addAddress($address);
        }
        $mail->Subject = $subject;
        $mail->isHTML(true);
        $mail->Body    = $html;
        $mail->AltBody = $text;
        $mail->send();
        return true;
    } catch (Throwable $ex) {
        // Güvenlik: SMTP şifresi vb. log'a yazılmaz; yalnızca hata metni
        app_log('ERROR', 'Mail could not be sent (' . $subject . '): ' . $ex->getMessage());
        return false;
    }
}

// E-postalardaki linkler için tam adres: absolute_url('admin/bookings/5')
// -> https://site.org/admin/bookings/5 (config.php 'base_url')
function absolute_url(string $path): string
{
    return rtrim((string) config('base_url', ''), '/') . url($path);
}

// Bir e-posta şablonunu (app/templates/email/*.php) çalıştırıp çıktısını metin olarak döndürür.
// $vars şablonda değişken olarak kullanılır (ör. $vars['title'] -> $title).
function render_email(string $template, array $vars): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require APP_DIR . '/templates/email/' . $template . '.php';
    return (string) ob_get_clean();
}

// Yeni başvuruda personele bildirim: başvurulan merkezin aktif editörleri + aktif site
// yöneticileri. Güvenlik/KVKK: bu e-postada KİŞİSEL VERİ YOK; yalnızca "yeni başvuru var",
// merkez ve panel linki. Ayrıntıyı görmek için panele giriş gerekir.
// Alıcının panel dili bilinmediği için bu e-posta her zaman İngilizce (at_en() metinleri).
function booking_notify_staff(int $booking_id, int $center_id, string $booking_type): void
{
    $stmt = db()->prepare(
        "SELECT email FROM users
          WHERE is_active = 1 AND (role = 'admin' OR (role = 'editor' AND center_id = ?))"
    );
    $stmt->execute([$center_id]);
    $to = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $stmt = db()->prepare("SELECT name FROM center_translations WHERE center_id = ? AND lang = 'en'");
    $stmt->execute([$center_id]);
    $center = (string) $stmt->fetchColumn();

    $vars = [
        'heading' => at_en($booking_type === 'visit' ? 'mail.staff_heading_visit' : 'mail.staff_heading_event'),
        'intro'   => at_en('mail.staff_intro', ['center' => $center]),
        'button'  => at_en('mail.staff_button'),
        'link'    => absolute_url('admin/bookings/' . $booking_id),
        'footer'  => at_en('mail.staff_footer'),
        'lang'    => 'en',
        'funding' => lang_strings('en')['footer.funding'],   // panel e-postası her zaman İngilizce
    ];
    send_mail($to, at_en('mail.staff_subject', ['center' => $center]),
        render_email('notice', $vars),
        $vars['heading'] . "\n\n" . $vars['intro'] . "\n\n" . $vars['link'] . "\n\n" . $vars['footer']);
}

// Başvurana onay (confirmation) e-postası, başvurduğu dilde. Yalnızca başvuranın kendi
// girdiği bilgiler ve merkezin kurumsal iletişim bilgisi gider.
// $summary: booking_summary() çıktısı.
function booking_send_confirmation(string $email, array $summary): void
{
    booking_send_summary_mail($email, $summary, 'confirm');
}

// Başvurana özetli e-posta gönderir (şimdiki dilde, t() metinleriyle).
// $kind: metinlerin ön eki: 'confirm' (başvuru alındı), 'confirmed' (onaylandı),
// 'cancelled' (iptal edildi). Metinler: mail.<kind>_subject / _heading / _intro / _next.
// Başarılıysa true (send_mail sonucu).
function booking_send_summary_mail(string $email, array $summary, string $kind): bool
{
    $texts = [
        'heading' => t('mail.' . $kind . '_heading'),
        'intro'   => t('mail.' . $kind . '_intro'),
        'next'    => t('mail.' . $kind . '_next'),
    ];
    $html = render_email('confirmation', $texts + ['s' => $summary, 'lang' => current_lang()]);
    $text = $texts['heading'] . "\n\n" . $texts['intro'] . "\n\n";
    foreach ($summary['rows'] as [$label, $value]) {
        $text .= $label . ': ' . $value . "\n";
    }
    $text .= "\n" . $texts['next'] . "\n";
    if ($summary['contact'] !== '') {
        $text .= "\n" . t('mail.confirm_contact') . "\n" . $summary['contact'] . "\n";
    }
    $text .= "\n" . t('mail.confirm_footer') . "\n" . absolute_url('');
    return send_mail([$email], t('mail.' . $kind . '_subject', ['ref' => $summary['ref']]), $html, $text);
}

// Personel panelde başvuruyu "Confirmed" (processed) veya "Cancelled" yapınca başvurana
// e-posta. E-posta, personelin panel dilinde DEĞİL, başvuranın başvurduğu dilde
// (bookings.lang) gider; o dilde metin yoksa İngilizce (t() kuralı).
// Dönen: null = başvuranın e-postası yok (gönderilecek bir şey yok),
//        true = gönderildi (geliştirmede logs/mail.log'a yazıldı), false = gönderilemedi.
function booking_send_status_mail(int $booking_id, string $status): ?bool
{
    if (!in_array($status, ['processed', 'cancelled'], true)) {
        return null;
    }
    $stmt = db()->prepare(
        'SELECT id, booking_type, center_id, event_id, visit_date, slot_label,
                applicant_name, phone, email, participants, lang
           FROM bookings WHERE id = ?'
    );
    $stmt->execute([$booking_id]);
    $b = $stmt->fetch();
    if (!$b || $b['email'] === null || $b['email'] === '') {
        return null;
    }

    return with_language((string) $b['lang'], function () use ($b, $status) {
        // Merkez: pasif (kapatılmış) merkez olsa da adı ve iletişim bilgisi gerekir
        $stmt = db()->prepare(CENTER_SELECT . ' WHERE c.id = :id');
        $stmt->execute(['lang' => current_lang(), 'id' => (int) $b['center_id']]);
        $center = $stmt->fetch() ?: ['name' => '—', 'slug' => '', 'phone' => '', 'email' => ''];

        if ($b['booking_type'] === 'visit') {
            $what = t('book.visit_what');
            $when = format_date((string) $b['visit_date']) . ($b['slot_label'] ? ', ' . $b['slot_label'] : '');
        } else {
            // Etkinlik silinmişse (veya merkezi kapatılmışsa) adı ve tarihi yerine "—"
            $event = $b['event_id'] !== null ? get_event((int) $b['event_id']) : null;
            $what  = $event['title'] ?? '—';
            $when  = $event === null ? '—'
                : format_date_range($event['start_date'], $event['end_date'])
                  . (format_time($event['start_time']) !== '' ? ', ' . format_time($event['start_time']) : '');
        }
        $values = [
            'participants'   => $b['participants'],
            'applicant_name' => $b['applicant_name'],
            'phone'          => $b['phone'],
            'email'          => $b['email'],
        ];
        $summary = booking_summary((int) $b['id'], $what, $center, $when, $values);
        return booking_send_summary_mail($b['email'], $summary, $status === 'processed' ? 'confirmed' : 'cancelled');
    });
}

// "Şifremi unuttum" e-postası (istek yapılırken seçili panel dilinde). İçinde tek kullanımlık, 1 saat
// geçerli bağlantı ve hangi hesap olduğu (kullanıcı adı) yazar.
function password_reset_send(array $user, string $token): void
{
    $vars = [
        'heading' => at('reset.mail_heading'),
        'intro'   => at('reset.mail_intro', ['username' => $user['username'], 'minutes' => PASSWORD_RESET_MINUTES]),
        'button'  => at('reset.mail_button'),
        'link'    => absolute_url('admin/reset?token=' . $token),
        'footer'  => at('reset.mail_footer'),
        'lang'    => admin_lang(),
        'funding' => lang_strings('en')['footer.funding'],
    ];
    send_mail([$user['email']], at('reset.mail_subject'), render_email('notice', $vars),
        $vars['heading'] . "\n\n" . $vars['intro'] . "\n\n" . $vars['link'] . "\n\n" . $vars['footer']);
}
