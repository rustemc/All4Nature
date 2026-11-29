<?php
// Yönetim paneli için ortak araçlar: panel dili ve metinleri (at), panel sayfasını
// açma (render_admin), yönlendirme (redirect), tek seferlik bildirimler (flash).
// Panel varsayılan olarak İngilizcedir; isteyen üst çubuktaki düğmeyle tr/bg/ro/ka seçer.
// Metinler app/lang/admin.php (İngilizce) ve admin_tr.php, admin_bg.php ... dosyalarından gelir.

// Panel dili AYRI bir oturum anahtarında (admin_lang) tutulur: ziyaretçi sitesinin dil
// seçimine (lang) dokunmaz, sitedeki içerik sorguları etkilenmez. Hesaba/veritabanına yazılmaz.
// Düğmeler ?alang=tr adresine gider; seçim kaydedilir ve adres temizlenerek aynı sayfaya dönülür.
function init_admin_language(): void
{
    if (isset($_GET['alang']) && is_string($_GET['alang'])) {
        // Güvenlik: yalnızca listedeki diller kabul edilir; başka her şey İngilizceye döner
        $_SESSION['admin_lang'] = array_key_exists($_GET['alang'], LANGUAGES) ? $_GET['alang'] : DEFAULT_LANG;
        // Adreste ?alang= kalmasın (yenileme, favori, paylaşma): diğer filtreler korunarak
        // aynı sayfaya yönlendirilir. Yalnızca GET isteğinde; form gönderimine dokunulmaz.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $query = $_GET;
            unset($query['alang']);
            redirect(current_path() . ($query ? '?' . http_build_query($query) : ''));
        }
    }
    if (!isset($_SESSION['admin_lang']) || !array_key_exists($_SESSION['admin_lang'], LANGUAGES)) {
        $_SESSION['admin_lang'] = DEFAULT_LANG;
    }
}

function admin_lang(): string
{
    $lang = $_SESSION['admin_lang'] ?? DEFAULT_LANG;
    return array_key_exists($lang, LANGUAGES) ? $lang : DEFAULT_LANG;
}

// Dil düğmesindeki linkler: aynı sayfa, farklı panel dili (diğer filtreler korunur)
function admin_lang_url(string $lang): string
{
    $query = $_GET;
    $query['alang'] = $lang;
    return url(current_path()) . '?' . http_build_query($query);
}

// Bir panel dil dosyasını okur. İngilizce: lang/admin.php, diğerleri: lang/admin_tr.php vb.
function admin_strings(string $lang): array
{
    static $cache = [];
    if (!isset($cache[$lang])) {
        // Güvenlik: dosya adı yalnızca LANGUAGES listesindeki kodlardan oluşur
        $file = APP_DIR . '/lang/' . ($lang === DEFAULT_LANG ? 'admin' : 'admin_' . $lang) . '.php';
        $cache[$lang] = array_key_exists($lang, LANGUAGES) && is_file($file) ? require $file : [];
    }
    return $cache[$lang];
}

// Belirli bir dilde panel metni. Seçilen dilde yoksa İngilizcesi, orada da yoksa
// anahtarın kendisi gösterilir (eksik fark edilsin). {yer} tutucular $replace ile dolar.
function admin_text(string $lang, string $key, array $replace = []): string
{
    $text = admin_strings($lang)[$key] ?? admin_strings(DEFAULT_LANG)[$key] ?? $key;
    foreach ($replace as $name => $value) {
        $text = str_replace('{' . $name . '}', (string) $value, $text);
    }
    return $text;
}

// Panel metni (seçili panel dilinde): at('users.title') -> "Users"
// DİKKAT: at() HTML kaçırması yapmaz; ekrana basarken e(at(...)) kullan.
function at(string $key, array $replace = []): string
{
    return admin_text(admin_lang(), $key, $replace);
}

// Her zaman İngilizce panel metni (ör. personele giden bildirim e-postası: alıcının dili bilinmez)
function at_en(string $key, array $replace = []): string
{
    return admin_text(DEFAULT_LANG, $key, $replace);
}

// app/admin içindeki bir panel sayfasını açar. $params: adresten gelen değerler (ör. id).
function render_admin(string $page, array $params = []): void
{
    // Güvenlik: panel sayfaları arama motorlarında görünmesin, tarayıcı önbelleğe almasın
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
    init_admin_language();                // panel dilini belirle (?alang= ya da oturum)

    $file = APP_DIR . '/admin/' . $page . '.php';
    // Güvenlik: yalnızca harf/rakam/alt çizgi/tire içeren sayfa adları kabul edilir
    if (!preg_match('/^[a-z0-9_-]+$/', $page) || !is_file($file)) {
        http_response_code(404);
        $file = APP_DIR . '/admin/not_found.php';
    }
    require $file;
}

// Başka bir site içi adrese gönderir ve çalışmayı durdurur.
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

// Bir sonraki sayfada bir kez gösterilecek bildirim ("Saved." gibi).
// $type: success | danger | info | warning (kaydedildi ama dikkat edilecek bir şey var)
function flash(string $type, string $text): void
{
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
}

function take_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// Formdan gelen metin alanı (yoksa boş metin). Baştaki/sondaki boşluk silinir.
function post_str(string $name): string
{
    $v = $_POST[$name] ?? '';
    return is_string($v) ? trim(clean_utf8($v)) : '';
}

// Formdan gelen tam sayı (yoksa veya sayı değilse null).
function post_int(string $name): ?int
{
    $v = $_POST[$name] ?? '';
    return (is_string($v) && preg_match('/^\d{1,9}$/', $v)) ? (int) $v : null;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

// Form hatası olan alana Bootstrap'in kırmızı çerçeve sınıfını ekler.
function invalid_class(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' is-invalid' : '';
}

// Alanın altındaki hata metni (yoksa boş). Alan adı yalnızca koddan gelir.
function field_error(array $errors, string $field): string
{
    if (!isset($errors[$field])) {
        return '';
    }
    return '<div class="invalid-feedback d-block" id="' . e($field) . '-error">' . e($errors[$field]) . '</div>';
}

// Kontenjan üst sınırları (formlarda ve hata metinlerinde aynı sayı kullanılsın diye tek yerde)
const MAX_CAPACITY      = 100000;         // etkinlik kontenjanı, merkezin konaklama kapasitesi
const SLOT_MAX_CAPACITY = 10000;          // bir ziyaret saatine gelebilecek en fazla kişi

// 24 saatlik saat seçimi (açılır liste). <input type="time"> tarayıcının/Windows'un diline göre
// 12 saatli (AM/PM) görünebiliyor; açılır liste herkesin ekranında aynı 24 saatli görünür.
// 30 dakikalık adımlar; listede olmayan mevcut bir değer (ör. 09:10) kaybolmasın diye eklenir.
// Güvenlik: sunucu yine de gelen değeri valid_time() ile doğrular (liste dışı değer gönderilebilir).
function time_select(string $id, string $name, string $value, bool $required = false, string $extra_class = '', string $aria = '', string $form = ''): string
{
    $options = [];
    for ($h = 5; $h <= 23; $h++) {
        foreach (['00', '30'] as $m) {
            $options[] = sprintf('%02d:%s', $h, $m);
        }
    }
    if ($value !== '' && !in_array($value, $options, true)) {
        $options[] = $value;
        sort($options);
    }
    $html = '<select class="form-select' . $extra_class . '" id="' . e($id) . '" name="' . e($name) . '"'
          . ($required ? ' required' : '') . ($form !== '' ? ' form="' . e($form) . '"' : '') . ($aria !== '' ? ' aria-describedby="' . e($aria) . '"' : '') . '>';
    $html .= '<option value=""' . ($value === '' ? ' selected' : '') . '>' . ($required ? '--:--' : '—') . '</option>';
    foreach ($options as $o) {
        $html .= '<option value="' . e($o) . '"' . ($o === $value ? ' selected' : '') . '>' . e($o) . '</option>';
    }
    return $html . '</select>';
}

// Zorunlu alan işareti: etiketin yanına kırmızı yıldız. Ekran okuyucular yıldızı okumaz
// (aria-hidden); alanın "required" özelliği zaten "zorunlu" diye okunur.
function required_mark(): string
{
    return ' <span class="req" aria-hidden="true">*</span>';
}

// Formun üstündeki tek satırlık açıklama: "* Required field"
function required_legend(): string
{
    return '<p class="small text-muted mb-3"><span class="req" aria-hidden="true">*</span> '
        . e(at('common.required_legend')) . '</p>';
}

// Adresteki pozitif tam sayı (?center=3, ?page=2 gibi). Yoksa veya geçersizse null.
function get_int(string $name): ?int
{
    $v = $_GET[$name] ?? '';
    return (is_string($v) && preg_match('/^[1-9]\d{0,8}$/', $v)) ? (int) $v : null;
}

// Adresteki sayfa numarası (?page=3). Yoksa 1; son sayfadan büyükse son sayfa.
function get_page_number(int $pages): int
{
    return min(get_int('page') ?? 1, max(1, $pages));
}

// Sayfalı liste sorgusunu çalıştırır: SQL'deki "?" değerlerini sırayla bağlar, en sondaki
// "LIMIT ? OFFSET ?" için sayfanın değerlerini ekler. LIMIT/OFFSET tam sayı olarak
// bağlanmalı (metin olarak bağlanırsa MySQL hata verir); bu yüzden execute([...]) yetmez.
function fetch_page(PDOStatement $stmt, array $values, int $page, int $per_page): array
{
    $i = 1;
    foreach ($values as $value) {
        $type = $value === null ? PDO::PARAM_NULL : (is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        $stmt->bindValue($i++, $value, $type);
    }
    $stmt->bindValue($i++, $per_page, PDO::PARAM_INT);
    $stmt->bindValue($i, ($page - 1) * $per_page, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

// Sayfa linki: filtreler korunur, sayfa numarası eklenir.
// admin_page_url('admin/news', ['center' => 3], 2) -> /admin/news?center=3&page=2
function admin_page_url(string $path, array $query, int $page): string
{
    return url($path) . '?' . http_build_query($query + ['page' => $page]);
}

// Panelde tarih: '2026-12-05' -> "5 Dec 2026". Ay adı panel dilindeki 'mon.N' metninden gelir.
function admin_date(?string $ymd): string
{
    if ($ymd === null || $ymd === '') {
        return '';
    }
    $ts = strtotime($ymd);
    return $ts === false ? $ymd : date('j', $ts) . ' ' . at('mon.' . date('n', $ts)) . ' ' . date('Y', $ts);
}

// Panelde tarih + saat: '2026-12-05 14:30:00' -> "5 Dec 2026, 14:30"
function admin_datetime(?string $datetime): string
{
    if ($datetime === null || $datetime === '') {
        return '';
    }
    $ts = strtotime($datetime);
    return $ts === false ? $datetime : date('j', $ts) . ' ' . at('mon.' . date('n', $ts)) . ' ' . date('Y, H:i', $ts);
}

// Adresteki ?center=3 değerini okur. Geçerli değilse (yok, sayı değil, kullanıcının
// yönetemediği bir merkez) null döner. $centers: managed_centers() sonucu.
function selected_center_from_query(array $centers): ?int
{
    $id = get_int('center');
    // Güvenlik: yalnızca kullanıcının yönetebildiği merkezler kabul edilir
    return in_array($id, array_map('intval', array_column($centers, 'id')), true) ? $id : null;
}

// Yazarken anlık kontrol (admin.js) için gereken metinler ve sınırlar.
// Metinler lang/admin.php'den gelir; JS dosyasına metin gömülmesin diye
// sayfanın altına JSON olarak basılır (bkz. templates/bottom.php).
function live_check_config(): array
{
    return [
        'username_pattern' => '^[A-Za-z0-9._-]+$',   // sunucudaki kural ile aynı (user_form, setup)
        'username_min'     => 3,
        'username_max'     => 60,
        'full_name_pattern' => FULL_NAME_PATTERN,
        'full_name_min'    => 2,
        'password_min'     => PASSWORD_MIN_LENGTH,
        'password_max'     => PASSWORD_MAX_LENGTH,
        'msg' => [
            'too_short'      => at('live.too_short'),
            'username_chars' => at('live.username_chars'),
            'full_name_chars' => at('live.full_name_chars'),
            'email'          => at('live.email'),
            'ok'             => at('live.ok'),
            'match'          => at('live.match'),
            'mismatch'       => at('live.mismatch'),
            'too_long'       => at('live.too_long'),
        ],
    ];
}

// Ad Soyad kuralı: harfle başlar; harf (her alfabe: ç, ş, Gürcü harfleri...),
// boşluk, kesme işareti, nokta ve tire olabilir. /u = metni UTF-8 harf harf oku.
// admin.js aynı kuralı kullanır (bkz. live_check_config).
const FULL_NAME_PATTERN = "^[\\p{L}\\p{M}][\\p{L}\\p{M} .'-]*$";

// Formdan gelen Ad Soyad: baştaki/sondaki boşluk atılır, aradaki çoklu boşluk teke iner
function post_full_name(): string
{
    return preg_replace('/\s+/u', ' ', post_str('full_name')) ?? '';
}

// Ad Soyad kurala uyuyor mu? (2-100 karakter)
function full_name_ok(string $name): bool
{
    $len = mb_strlen($name, 'UTF-8');
    return $len >= 2 && $len <= 100 && preg_match('/' . FULL_NAME_PATTERN . '/u', $name) === 1;
}

// Panelde gösterilecek ad: Ad Soyad girilmemişse (eski hesaplar) kullanıcı adı
function user_display_name(array $user): string
{
    $name = (string) ($user['full_name'] ?? '');
    return $name !== '' ? $name : (string) $user['username'];
}

// Bilgisayardaki/sunucudaki veritabanında çalıştırılmamış güncelleme dosyaları
// (database/updates/). Panoda yalnızca site yöneticisine uyarı olarak gösterilir.
// Her dosya için "bu güncelleme yapıldı mı?" sorusunu soran küçük bir SQL var;
// sonuç 0'dan büyükse güncelleme EKSİK demektir. Yeni bir güncelleme dosyası
// eklenince buraya da bir satır eklenir.
function missing_db_updates(): array
{
    $checks = [
        '2026-11-29-stage3.sql' =>
            "SELECT COUNT(*) = 0 FROM information_schema.TABLES
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'visit_slot_overrides'",
        '2026-11-29-users-full-name.sql' =>
            "SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'full_name'",
        '2026-11-29-booking-archive.sql' =>
            "SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bookings' AND COLUMN_NAME = 'archived_at'",
        '2026-11-29-booking-stats.sql' =>
            "SELECT COUNT(*) = 0 FROM information_schema.TABLES
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'booking_stats'",
        '2026-11-29-visitor-counter.sql' =>
            "SELECT COUNT(*) = 0 FROM information_schema.TABLES
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'visitor_hashes'",
        '2026-11-29-password-resets.sql' =>
            "SELECT COUNT(*) = 0 FROM information_schema.TABLES
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'password_resets'",
        // Veri güncellemesi: eski harita metni hâlâ duruyorsa çalıştırılmamış demektir
        '2026-11-29-center-addresses.sql' =>
            "SELECT COUNT(*) FROM centers WHERE maps_query IN ('Malko Tarnovo, Bulgaria', 'Sulina Visitor Center, Danube Delta, Romania')",
    ];
    $missing = [];
    foreach ($checks as $file => $sql) {
        try {
            // Sorgular yalnızca bu dosyada yazılı sabit metin; dışarıdan değer almaz
            if ((int) db()->query($sql)->fetchColumn() > 0) {
                $missing[] = $file;
            }
        } catch (PDOException $ex) {
            $missing[] = $file;    // tablo/sütun hiç yoksa sorgu hata verir: güncelleme eksik
        }
    }
    return $missing;
}
