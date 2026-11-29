<?php
// Panel giriş sayfası. Kullanıcı adı + şifre sorar.
// Güvenlik: 5 hatalı denemeden sonra 2 dakika bekletilir (kullanıcı adına
// ve IP'ye göre ayrı ayrı); hata mesajı kullanıcı adının var olup olmadığını
// belli etmez.

if (current_user() !== null) {
    redirect('admin');
}

$error    = null;
$username = '';

if (!app_key_ok()) {
    // app_key yoksa IP özeti güvenli hesaplanamaz; giriş açılmaz
    $error = at('login.no_key');
} elseif ((int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
    // Henüz hiç hesap yoksa ilk yönetici kurulumuna gönder
    redirect('admin/setup');
} elseif (is_post()) {
    csrf_check();
    $username = mb_substr(post_str('username'), 0, 60);
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    $result = attempt_login($username, $password);
    if (isset($result['user'])) {
        login_user($result['user']);
        redirect('admin');
    }
    if (isset($result['locked'])) {
        $error = at('login.locked', ['seconds' => $result['locked']]);
    } else {
        // Bu deneme 5. hata olduysa kullanıcıya bekleme süresini hemen söyle
        $wait  = login_lock_remaining($username);
        $error = $wait > 0 ? at('login.locked', ['seconds' => $wait]) : at('login.failed');
    }
    app_log('INFO', 'Failed admin login');       // kişisel veri (kullanıcı adı/IP) yazılmaz
}

$title = at('login.title');
$bare  = true;
require __DIR__ . '/templates/top.php';
?>
<div class="admin-card">
    <h1 class="h4 mb-3"><?= e(at('login.title')) ?></h1>
    <?php if ($error): ?>
        <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if (app_key_ok()): ?>
        <form method="post" action="<?= e(url('admin/login')) ?>" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="username"><?= e(at('login.username')) ?></label>
                <input class="form-control" id="username" name="username" value="<?= e($username) ?>"
                       autocomplete="username" required maxlength="60" autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password"><?= e(at('login.password')) ?></label>
                <input class="form-control" id="password" name="password" type="password"
                       autocomplete="current-password" required maxlength="200">
            </div>
            <button type="submit" class="btn btn-accent w-100"><?= e(at('login.submit')) ?></button>
        </form>
        <p class="mt-3 mb-0 small text-center"><a href="<?= e(url('admin/forgot')) ?>"><?= e(at('reset.forgot_link')) ?></a></p>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/templates/bottom.php';
