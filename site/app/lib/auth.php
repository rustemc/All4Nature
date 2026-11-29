<?php
// Yönetim paneli girişi: kullanıcı adı + şifre kontrolü, hatalı deneme kilidi
// (5 hata = 2 dakika bekleme), oturum süresi ve rol (admin / editor) kontrolleri.
// Panel sayfaları en başta require_login() veya require_admin() çağırır.

const LOGIN_MAX_FAILURES   = 5;       // aynı IP'den bu kadar hatalı denemeden sonra...
const LOGIN_LOCK_SECONDS   = 120;     // ...bu kadar saniye beklenir (2 dk)
const LOGIN_MAX_PER_USER   = 20;      // bir kullanıcı adına TÜM IP'lerden 2 dk'da en fazla deneme (dağıtık saldırıya karşı)
const SESSION_IDLE_SECONDS = 1800;    // 30 dk işlem yapılmazsa oturum kapanır
const SESSION_MAX_SECONDS  = 28800;   // işlem yapılsa bile girişten 8 saat sonra yeniden şifre istenir
const PASSWORD_MIN_LENGTH  = 10;
const PASSWORD_MAX_LENGTH  = 72;      // password_hash (bcrypt) 72 bayttan sonrasını dikkate almaz
const PASSWORD_COST        = 12;      // şifre özetinin "zorluğu"; PHP sürümü değişse de hep aynı kalsın diye sabit

// Var olmayan kullanıcı için sahte şifre kontrolünde kullanılan özet (aynı zorlukta, cost 12).
// Böylece var olan ve olmayan kullanıcı adları aynı sürede cevaplanır.
const DUMMY_PASSWORD_HASH = '$2y$12$gI/nTA6OhkTeo.XBY9lGNezx9feXuLubDsWaZksjSBKbKpH5ngN72';

// app_key ayarlanmış ve yeterince uzun mu? (bkz. config.example.php)
function app_key_ok(): bool
{
    $key = (string) config('app_key', '');
    return strlen($key) >= 32 && strpos($key, 'BURAYA-') !== 0;
}

// IP adresinin tek yönlü özeti. KVKK: IP'nin kendisi veritabanına yazılmaz.
// Güvenlik: yalnızca REMOTE_ADDR kullanılır; X-Forwarded-For gibi başlıkları
// ziyaretçi istediği gibi yazabildiği için onlara güvenilmez.
function ip_hash(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return hash_hmac('sha256', $ip, (string) config('app_key', ''));
}

// Şifre özeti üretir (her yerde aynı yöntem ve zorluk)
function make_password_hash(string $password): string
{
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => PASSWORD_COST]);
}

// Kilit var mı? Varsa kalan bekleme süresi (saniye), yoksa 0.
// Kural: son 2 dakikada bu IP'den 5'ten fazla deneme VEYA bu kullanıcı adına
// (her yerden) 20'den fazla deneme. Neden ikisi: tek bir saldırgan IP'sinden
// hızla kilitlenir; ama bir yabancı başka yerden 5 yanlış deneme yaparak gerçek
// admini sürekli dışarıda bırakamaz (kullanıcı adı sınırı daha yüksek).
// Süre SQL içinde hesaplanır: PHP ile MySQL saat dilimi farklı olsa da doğru çıkar.
// $including_current: şu anki deneme zaten kaydedildiyse true (sınırlar 1 artar).
function login_lock_remaining(string $username, bool $including_current = false): int
{
    $extra = $including_current ? 1 : 0;
    $checks = [
        ['SELECT COUNT(*) AS n, TIMESTAMPDIFF(SECOND, NOW(), MIN(attempted_at) + INTERVAL ? SECOND) AS wait_s
             FROM login_attempts WHERE ip_hash = ? AND attempted_at > (NOW() - INTERVAL ? SECOND)',
         [LOGIN_LOCK_SECONDS, ip_hash(), LOGIN_LOCK_SECONDS], LOGIN_MAX_FAILURES + $extra],
        ['SELECT COUNT(*) AS n, TIMESTAMPDIFF(SECOND, NOW(), MIN(attempted_at) + INTERVAL ? SECOND) AS wait_s
             FROM login_attempts WHERE username = ? AND attempted_at > (NOW() - INTERVAL ? SECOND)',
         [LOGIN_LOCK_SECONDS, $username, LOGIN_LOCK_SECONDS], LOGIN_MAX_PER_USER + $extra],
    ];
    $wait = 0;
    foreach ($checks as [$sql, $args, $limit]) {
        $stmt = db()->prepare($sql);
        $stmt->execute($args);
        $row = $stmt->fetch();
        if ((int) $row['n'] >= $limit) {
            $wait = max($wait, (int) $row['wait_s'], 1);
        }
    }
    return $wait;
}

// Bir deneme kaydı ekler. Giriş sayfası bunu şifreyi kontrol etmeden ÖNCE çağırır:
// aynı anda gönderilen çok sayıda istek de sayılsın, sınırı aşamasın diye.
// Başarılı girişte kayıt silinir; yani tablo yalnızca hatalı denemeleri tutar.
function record_login_attempt(string $username): int
{
    $stmt = db()->prepare('INSERT INTO login_attempts (username, ip_hash) VALUES (?, ?)');
    $stmt->execute([mb_substr($username, 0, 60), ip_hash()]);
    cleanup_login_attempts();
    return (int) db()->lastInsertId();
}

// Bir günden eski kayıtlar artık işe yaramaz; tablo büyümesin (KVKK: gereksiz veri tutulmaz)
function cleanup_login_attempts(): void
{
    db()->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
}

// Giriş denemesi: önce deneme kaydedilir, sonra kilit kontrol edilir, sonra şifre.
// Döndürür: ['user' => satır] başarılıysa, ['locked' => saniye] kilitliyse, [] yanlışsa.
function attempt_login(string $username, string $password): array
{
    $attempt_id = record_login_attempt($username);
    // Bu deneme dahil sayılır: 6. deneme (5 hatadan sonra) kilide takılır
    $wait = login_lock_remaining($username, true);
    if ($wait > 0) {
        return ['locked' => $wait];           // kilitliyken şifre hiç kontrol edilmez
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE username = ? AND is_active = 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch() ?: null;

    // Güvenlik: kullanıcı yoksa bile sahte bir şifre kontrolü yapılır. Böylece
    // "bu kullanıcı adı var mı?" sorusunun cevabı cevap süresinden anlaşılmaz.
    $ok = password_verify($password, $user['password_hash'] ?? DUMMY_PASSWORD_HASH) && $user !== null;
    if (!$ok) {
        return [];                            // deneme kaydı kalır = hatalı deneme sayılır
    }

    // Başarılı giriş: YALNIZCA bu kullanıcının kayıtları silinir. (Bu IP'nin başka
    // kullanıcı adlarına yaptığı hatalı denemeler silinmez; yoksa bir editör kendi
    // girişiyle sayacı sıfırlayıp admin şifresini sınırsız deneyebilirdi.)
    db()->prepare('DELETE FROM login_attempts WHERE id = ? OR username = ?')->execute([$attempt_id, $username]);

    // Şifre özeti eski yöntem/zorluktaysa sessizce yenilenir
    if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT, ['cost' => PASSWORD_COST])) {
        $user['password_hash'] = set_user_password((int) $user['id'], $password);
    }

    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
    return ['user' => $user];
}

// Kullanıcıyı oturuma alır.
function login_user(array $user): void
{
    // Güvenlik (session fixation): giriş anında oturum kimliği yenilenir; saldırgan
    // önceden bildiği bir kimliği kurbanına verip sonra o oturumu kullanamaz
    session_regenerate_id(true);
    $_SESSION['user_id']       = (int) $user['id'];
    $_SESSION['pw_fingerprint'] = password_fingerprint($user['password_hash']);
    $_SESSION['last_activity'] = time();
    $_SESSION['login_at']      = time();
    unset($_SESSION['csrf_token']);           // yeni oturum, yeni CSRF token
}

function logout_user(): void
{
    $lang       = $_SESSION['lang'] ?? null;          // dil seçimleri kalsın, gerisi silinsin
    $admin_lang = $_SESSION['admin_lang'] ?? null;
    $_SESSION = [];
    session_regenerate_id(true);
    if ($lang !== null) {
        $_SESSION['lang'] = $lang;
    }
    if ($admin_lang !== null) {
        $_SESSION['admin_lang'] = $admin_lang;
    }
}

// Şifre değişince eski oturumların düşmesi için şifre özetinin kısa bir izi
function password_fingerprint(string $password_hash): string
{
    return substr(hash('sha256', $password_hash), 0, 16);
}

// Kullanıcı kendi şifresini değiştirdiğinde, kendi oturumu düşmesin diye yeni izi kaydeder
function refresh_own_session_fingerprint(): void
{
    $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id'] ?? 0]);
    $_SESSION['pw_fingerprint'] = password_fingerprint((string) $stmt->fetchColumn());
}

// Giriş yapmış kullanıcı (yoksa null). Her istekte veritabanından okunur:
// hesap pasif yapılırsa veya şifresi değişirse oturum hemen geçersiz olur.
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    // 30 dk hareketsizlikten sonra oturum kapanır (açık unutulan bilgisayarlar için)
    // Ayrıca girişten 8 saat sonra her durumda kapanır: çalınmış bir oturum çerezi
    // sürekli kullanılarak sonsuza kadar açık tutulamasın
    if (time() - (int) ($_SESSION['last_activity'] ?? 0) > SESSION_IDLE_SECONDS
        || time() - (int) ($_SESSION['login_at'] ?? 0) > SESSION_MAX_SECONDS) {
        logout_user();
        $_SESSION['flash'] = ['type' => 'info', 'text' => at('login.expired')];
        return null;
    }
    $stmt = db()->prepare(
        'SELECT u.*, ct.name AS center_name
           FROM users u
           LEFT JOIN center_translations ct ON ct.center_id = u.center_id AND ct.lang = ?
          WHERE u.id = ? AND u.is_active = 1'
    );
    $stmt->execute([DEFAULT_LANG, $_SESSION['user_id']]);
    $row = $stmt->fetch();
    if (!$row || !hash_equals((string) ($_SESSION['pw_fingerprint'] ?? ''), password_fingerprint($row['password_hash']))) {
        logout_user();
        return null;
    }
    $_SESSION['last_activity'] = time();
    $user = $row;
    return $user;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

// Giriş yapılmamışsa giriş sayfasına gönderir.
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        redirect('admin/login');
    }
    return $user;
}

// Yalnızca site yöneticisi (admin) girebilir; editör 403 hatası alır.
function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        render_admin('forbidden');
        exit;
    }
    return $user;
}

// Merkez kapsamı: admin için null (= tüm merkezler), editör için kendi merkezinin
// numarası. Sonraki aşamalarda HER sorgu bunu kullanarak "WHERE center_id = ?" ekler.
function user_center_scope(): ?int
{
    $u = current_user();
    if ($u === null) {
        throw new RuntimeException('user_center_scope() called without login');
    }
    return $u['role'] === 'admin' ? null : (int) $u['center_id'];
}

// Bu kullanıcı bu merkezin verisini görebilir/değiştirebilir mi?
function can_access_center(int $center_id): bool
{
    $scope = user_center_scope();
    return $scope === null || $scope === $center_id;
}

// Şifreyi değiştirir ve yeni özeti döndürür (oturum izini aynı özetten hesaplamak için)
function set_user_password(int $user_id, string $password): string
{
    $hash = make_password_hash($password);
    $stmt = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $stmt->execute([$hash, $user_id]);
    return $hash;
}

// Şifre kurallarına uyuyor mu? Uymuyorsa hata metni, uyuyorsa null.
function password_problem(string $password, string $confirm): ?string
{
    if (strpos($password, "\0") !== false) {
        return at('password.invalid_char');   // bcrypt boş (NUL) karakteri kabul etmez
    }
    // En az uzunluk KARAKTER olarak sayılır (ş, ğ veya Gürcü harfi de 1 karakter);
    // en fazla uzunluk BAYT olarak sayılır, çünkü bcrypt'in sınırı 72 bayttır
    // (ş gibi harfler 2, Gürcü harfleri 3 bayt tutar). admin.js de aynı şekilde sayar.
    if (mb_strlen($password, 'UTF-8') < PASSWORD_MIN_LENGTH) {
        return at('password.too_short', ['n' => PASSWORD_MIN_LENGTH]);
    }
    if (strlen($password) > PASSWORD_MAX_LENGTH) {
        return at('password.too_long', ['n' => PASSWORD_MAX_LENGTH]);
    }
    if ($password !== $confirm) {
        return at('password.mismatch');
    }
    return null;
}

// --- "Şifremi unuttum" (e-postayla şifre sıfırlama) ---------------------------
const PASSWORD_RESET_MINUTES = 60;       // bağlantı 1 saat geçerli
const PASSWORD_RESET_RATE_MAX = 5;       // aynı IP'den saatte en fazla 5 istek

// Bu IP'den son bir saatte çok fazla sıfırlama isteği geldi mi? (IP değil, özeti saklanır)
function password_reset_rate_limited(): bool
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM rate_limits
          WHERE ip_hash = ? AND action = 'reset' AND created_at > (NOW() - INTERVAL 1 HOUR)"
    );
    $stmt->execute([ip_hash()]);
    return (int) $stmt->fetchColumn() >= PASSWORD_RESET_RATE_MAX;
}

// Kullanıcı için yeni bir tek kullanımlık kod üretir; eski kodlarını siler.
// Dönen: e-postaya konacak kod (yalnızca bir kez görülür; veritabanında özeti durur).
function password_reset_create(int $user_id): string
{
    // random_bytes: tahmin edilemeyen, kriptografik olarak güvenli rastgele sayı
    $token = bin2hex(random_bytes(32));
    db()->prepare('DELETE FROM password_resets WHERE user_id = ? OR expires_at < NOW()')->execute([$user_id]);
    db()->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL ? MINUTE)')
        ->execute([$user_id, hash('sha256', $token), PASSWORD_RESET_MINUTES]);
    return $token;
}

// Adresteki koda ait aktif kullanıcıyı bulur (süresi geçmişse veya kod yanlışsa null).
function password_reset_user(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    $stmt = db()->prepare(
        'SELECT u.* FROM password_resets r
           JOIN users u ON u.id = r.user_id AND u.is_active = 1
          WHERE r.token_hash = ? AND r.expires_at > NOW()'
    );
    $stmt->execute([hash('sha256', $token)]);
    $row = $stmt->fetch();
    return $row ?: null;
}

// Şifre değişince kullanıcının bütün sıfırlama kodları geçersiz olur (tek kullanımlık)
function password_reset_clear(int $user_id): void
{
    db()->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$user_id]);
}
