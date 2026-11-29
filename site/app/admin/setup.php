<?php
// İlk yönetici hesabını oluşturma sayfası (/admin/setup).
// Yalnızca veritabanında HİÇ kullanıcı yokken çalışır; ilk hesap açılınca
// kendiliğinden kapanır. Güvenlik: siteyi ilk bulan yabancı admin olamasın diye
// config.php'deki app_key (yalnızca sunucu sahibinin bildiği metin) sorulur.

function users_exist(): bool
{
    return (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
}

if (users_exist()) {
    flash('info', at('setup.closed'));
    redirect('admin/login');
}

$errors = [];
$values = ['username' => '', 'full_name' => '', 'email' => ''];

if (!app_key_ok()) {
    $errors['general'] = at('login.no_key');
} elseif (is_post()) {
    csrf_check();
    $values['username'] = post_str('username');
    $values['full_name'] = post_full_name();
    $values['email']    = post_str('email');
    $key      = (string) ($_POST['setup_key'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['password_confirm'] ?? '');

    // Yanlış anahtar denemeleri de giriş kilidine sayılır (tahmin etmeyi zorlaştırır)
    $wait = login_lock_remaining('#setup');   // '#' geçerli kullanıcı adında olamaz; gerçek bir hesapla karışmaz
    if ($wait > 0) {
        $errors['general'] = at('login.locked', ['seconds' => $wait]);
    } elseif (!hash_equals((string) config('app_key'), $key)) {
        record_login_attempt('#setup');
        $errors['setup_key'] = at('setup.key_wrong');
    }
    if (!preg_match('/^[A-Za-z0-9._-]{3,60}$/', $values['username'])) {
        $errors['username'] = at('users.err_username');
    }
    if (!full_name_ok($values['full_name'])) {
        $errors['full_name'] = at('users.err_full_name');
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 190) {
        $errors['email'] = at('users.err_email');
    }
    $problem = password_problem($password, $confirm);
    if ($problem !== null) {
        $errors['password'] = $problem;
    }

    if (!$errors) {
        // Aynı anda iki kişi formu gönderirse diye son bir kontrol
        if (users_exist()) {
            redirect('admin/login');
        }
        $stmt = db()->prepare(
            "INSERT INTO users (username, full_name, password_hash, email, role, center_id, is_active)
             VALUES (?, ?, ?, ?, 'admin', NULL, 1)"
        );
        $stmt->execute([$values['username'], $values['full_name'], make_password_hash($password), $values['email']]);
        app_log('INFO', 'First administrator account created');
        flash('success', at('setup.done'));
        redirect('admin/login');
    }
}

$title = at('setup.title');
$bare  = true;
require __DIR__ . '/templates/top.php';
?>
<div class="admin-card admin-card-wide">
    <h1 class="h4 mb-2"><?= e(at('setup.title')) ?></h1>
    <p class="text-muted"><?= e(at('setup.intro')) ?></p>
    <?php if (isset($errors['general'])): ?>
        <div class="alert alert-danger" role="alert"><?= e($errors['general']) ?></div>
    <?php endif; ?>
    <?php if (app_key_ok()): ?>
        <form method="post" action="<?= e(url('admin/setup')) ?>" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="setup_key"><?= e(at('setup.key')) ?></label>
                <input class="form-control<?= invalid_class($errors, 'setup_key') ?>" id="setup_key" name="setup_key"
                       type="password" autocomplete="off" required data-live="key">
                <?= field_error($errors, 'setup_key') ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="full_name"><?= e(at('users.full_name')) ?></label>
                <input class="form-control<?= invalid_class($errors, 'full_name') ?>" id="full_name" name="full_name"
                       value="<?= e($values['full_name']) ?>" autocomplete="name" required maxlength="100"
                       aria-describedby="full_name-help" data-live="full_name">
                <div class="form-text" id="full_name-help"><?= e(at('users.full_name_help')) ?></div>
                <?= field_error($errors, 'full_name') ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="username"><?= e(at('users.username')) ?></label>
                <input class="form-control<?= invalid_class($errors, 'username') ?>" id="username" name="username"
                       value="<?= e($values['username']) ?>" autocomplete="username" required maxlength="60" data-live="username"
                       aria-describedby="username-help">
                <div class="form-text" id="username-help"><?= e(at('users.username_help')) ?></div>
                <?= field_error($errors, 'username') ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="email"><?= e(at('users.email')) ?></label>
                <input class="form-control<?= invalid_class($errors, 'email') ?>" id="email" name="email" type="email"
                       value="<?= e($values['email']) ?>" required maxlength="190" data-live="email">
                <?= field_error($errors, 'email') ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password"><?= e(at('password.new')) ?></label>
                <input class="form-control<?= invalid_class($errors, 'password') ?>" id="password" name="password"
                       type="password" autocomplete="new-password" required aria-describedby="password-help" data-live="password">
                <div class="form-text" id="password-help"><?= e(at('password.help', ['n' => PASSWORD_MIN_LENGTH])) ?></div>
                <?= field_error($errors, 'password') ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password_confirm"><?= e(at('password.confirm')) ?></label>
                <input class="form-control" id="password_confirm" name="password_confirm" type="password"
                       autocomplete="new-password" required data-live="confirm">
            </div>
            <button type="submit" class="btn btn-accent"><?= e(at('setup.title')) ?></button>
        </form>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/templates/bottom.php';
