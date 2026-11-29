<?php
// "Şifremi unuttum": /admin/forgot. Kullanıcı hesabının e-posta adresini yazar; bu adrese
// ait aktif hesap varsa 1 saat geçerli, tek kullanımlık bir bağlantı gönderilir.
// Güvenlik: cevap her durumda aynıdır (adresin kayıtlı olup olmadığı belli olmaz);
// aynı IP'den saatte en fazla 5 istek.

if (current_user() !== null) {
    redirect('admin');
}

$sent  = false;
$error = null;
$email = '';

if (is_post()) {
    csrf_check();
    $email = mb_substr(post_str('email'), 0, 190);
    if (password_reset_rate_limited()) {
        $error = at('reset.rate');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = at('reset.err_email');
    } else {
        db()->prepare("INSERT INTO rate_limits (ip_hash, action) VALUES (?, 'reset')")->execute([ip_hash()]);
        // Aynı adresi kullanan birden çok hesap olabilir: her birine ayrı bağlantı
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? AND is_active = 1');
        $stmt->execute([$email]);
        foreach ($stmt->fetchAll() as $user) {
            password_reset_send($user, password_reset_create((int) $user['id']));
        }
        app_log('INFO', 'Password reset requested');    // adres log'a yazılmaz
        $sent = true;
    }
}

$title = at('reset.forgot_title');
$bare  = true;
require __DIR__ . '/templates/top.php';
?>
<div class="admin-card">
    <h1 class="h4 mb-3"><?= e(at('reset.forgot_title')) ?></h1>
    <?php if ($sent): ?>
        <div class="alert alert-success" role="status"><?= e(at('reset.sent')) ?></div>
        <a class="btn btn-ghost btn-sm admin-btn-icon" href="<?= e(url('admin/login')) ?>"><?= admin_icon('back') ?><?= e(at('reset.back_login')) ?></a>
    <?php else: ?>
        <p class="small text-muted"><?= e(at('reset.forgot_help')) ?></p>
        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('admin/forgot')) ?>" class="admin-form" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="email"><?= e(at('users.email')) ?></label>
                <input class="form-control" id="email" name="email" type="email" value="<?= e($email) ?>"
                       autocomplete="email" required maxlength="190" autofocus>
            </div>
            <button type="submit" class="btn btn-accent w-100"><?= e(at('reset.send')) ?></button>
        </form>
        <p class="mt-3 mb-0 small"><a href="<?= e(url('admin/login')) ?>"><?= e(at('reset.back_login')) ?></a></p>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/templates/bottom.php';
