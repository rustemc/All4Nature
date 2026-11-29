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
    $html = render_email('confirmation', ['s' => $summary, 'lang' => current_lang()]);
    $text = t('mail.confirm_heading') . "\n\n"
        . t('mail.confirm_intro') . "\n\n";
    foreach ($summary['rows'] as [$label, $value]) {
        $text .= $label . ': ' . $value . "\n";
    }
    $text .= "\n" . t('mail.confirm_next') . "\n";
    if ($summary['contact'] !== '') {
        $text .= "\n" . t('mail.confirm_contact') . "\n" . $summary['contact'] . "\n";
    }
    $text .= "\n" . t('mail.confirm_footer') . "\n" . absolute_url('');
    send_mail([$email], t('mail.confirm_subject', ['ref' => $summary['ref']]), $html, $text);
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
