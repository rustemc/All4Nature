<?php
// Giriş yapmış kullanıcının kendi şifresini değiştirmesi (admin ve editör).
// Güvenlik: mevcut şifre tekrar sorulur; açık unutulmuş bir oturumu kullanan
// biri şifreyi değiştirip hesabı ele geçiremesin.

$me     = require_login();
$title  = at('password.title');
$active = 'password';
$errors = [];

if (is_post()) {
    csrf_check();
    $current = (string) ($_POST['current_password'] ?? '');
    $new     = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    $wait = login_lock_remaining($me['username']);
    if ($wait > 0) {
        $errors['current_password'] = at('login.locked', ['seconds' => $wait]);
    } elseif (!password_verify($current, $me['password_hash'])) {
        // Yanlış mevcut şifre de giriş kilidine sayılır (tahmin denemelerine karşı)
        record_login_attempt($me['username']);
        $errors['current_password'] = at('password.wrong_current');
    }
    $problem = password_problem($new, $confirm);
    if ($problem !== null) {
        $errors['password'] = $problem;
    }

    if (!$errors) {
        set_user_password((int) $me['id'], $new);
        refresh_own_session_fingerprint();
        session_regenerate_id(true);         // hassas işlemden sonra oturum kimliği yenilenir
        flash('success', at('password.changed'));
        redirect('admin');
    }
}

require __DIR__ . '/templates/top.php';
?>
<h1 class="h3 mb-3"><?= e(at('password.title')) ?></h1>
<form method="post" class="admin-form" action="<?= e(url('admin/password')) ?>" novalidate>
    <?= csrf_field() ?>
    <?= required_legend() ?>
    <!-- Tarayıcının şifre yöneticisi doğru hesabı bulsun diye gizli kullanıcı adı -->
    <input type="text" name="username" value="<?= e($me['username']) ?>" autocomplete="username" hidden>
    <div class="mb-3">
        <label class="form-label" for="current_password"><?= e(at('password.current')) ?><?= required_mark() ?></label>
        <input class="form-control<?= invalid_class($errors, 'current_password') ?>" id="current_password"
               name="current_password" type="password" autocomplete="current-password" required>
        <?= field_error($errors, 'current_password') ?>
    </div>
    <div class="mb-3">
        <label class="form-label" for="password"><?= e(at('password.new')) ?><?= required_mark() ?></label>
        <input class="form-control<?= invalid_class($errors, 'password') ?>" id="password" name="password"
               type="password" autocomplete="new-password" required aria-describedby="password-help" data-live="password">
        <div class="form-text" id="password-help"><?= e(at('password.help', ['n' => PASSWORD_MIN_LENGTH])) ?></div>
        <?= field_error($errors, 'password') ?>
    </div>
    <div class="mb-3">
        <label class="form-label" for="password_confirm"><?= e(at('password.confirm')) ?><?= required_mark() ?></label>
        <input class="form-control" id="password_confirm" name="password_confirm" type="password"
               autocomplete="new-password" required data-live="confirm">
    </div>
    <button type="submit" class="btn btn-accent"><?= e(at('common.save')) ?></button>
</form>
<?php require __DIR__ . '/templates/bottom.php';
