<?php
// Yeni şifre belirleme: /admin/reset?token=... ("Şifremi unuttum" e-postasındaki bağlantı).
// Kod geçerliyse (1 saat, tek kullanımlık) yeni şifre sorulur. Şifre değişince kullanıcının
// bütün sıfırlama kodları silinir ve başka cihazlardaki açık oturumları kapanır
// (oturum, şifre özetinin izine bağlı; bkz. current_user()).

if (current_user() !== null) {
    redirect('admin');
}

$token  = is_post() ? post_str('token') : (is_string($_GET['token'] ?? null) ? $_GET['token'] : '');
$user   = password_reset_user($token);
$errors = [];

if ($user !== null && is_post()) {
    csrf_check();
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm  = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';
    $problem  = password_problem($password, $confirm);
    if ($problem !== null) {
        $errors['password'] = $problem;
    } else {
        set_user_password((int) $user['id'], $password);
        password_reset_clear((int) $user['id']);
        app_log('INFO', 'Password reset completed for user #' . (int) $user['id']);
        flash('success', at('reset.done'));
        redirect('admin/login');
    }
}

$title = at('reset.title');
$bare  = true;
// Güvenlik: bu sayfanın adresinde kod var; başka siteye "nereden geldin" bilgisiyle gitmesin
header('Referrer-Policy: no-referrer');
require __DIR__ . '/templates/top.php';
?>
<div class="admin-card">
    <h1 class="h4 mb-3"><?= e(at('reset.title')) ?></h1>
    <?php if ($user === null): ?>
        <div class="alert alert-warning" role="alert"><?= e(at('reset.invalid')) ?></div>
        <a class="btn btn-accent btn-sm" href="<?= e(url('admin/forgot')) ?>"><?= e(at('reset.again')) ?></a>
    <?php else: ?>
        <form method="post" action="<?= e(url('admin/reset')) ?>" class="admin-form" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <!-- Tarayıcının şifre yöneticisi doğru hesabı bulsun diye gizli kullanıcı adı -->
            <input type="text" name="username" value="<?= e($user['username']) ?>" autocomplete="username" hidden>
            <p class="small text-muted"><?= e(at('reset.for_user', ['username' => $user['username']])) ?></p>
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
            <button type="submit" class="btn btn-accent w-100"><?= e(at('reset.submit')) ?></button>
        </form>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/templates/bottom.php';
