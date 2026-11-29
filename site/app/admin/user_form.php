<?php
// Kullanıcı ekleme (/admin/users/new) ve düzenleme (/admin/users/{id}).
// Yalnızca site yöneticisi (admin) kullanabilir.
// Kurallar: editörün bir merkezi olmak zorunda; admin kendini pasif yapamaz,
// kendi admin rolünü kaldıramaz; sistemde her zaman en az bir aktif admin kalır.

$me     = require_admin();
$active = 'users';
$id     = $params['id'] ?? null;          // adresten gelen kullanıcı numarası (yeni kayıtta yok)
$is_new = $id === null;

// Düzenlenecek kullanıcıyı oku
$user = ['username' => '', 'full_name' => '', 'email' => '', 'role' => 'editor', 'center_id' => null, 'is_active' => 1];
if (!$is_new) {
    $stmt = db()->prepare('SELECT id, username, full_name, email, role, center_id, is_active FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if (!$user) {
        render_admin('not_found');
        exit;
    }
}
$is_self = !$is_new && (int) $user['id'] === (int) $me['id'];

$centers    = managed_centers();          // admin olduğu için tüm merkezler
$center_ids = center_ids($centers);

// Kendisi hariç aktif admin sayısı (son admin korunması için)
function other_active_admins(?int $except_id): int
{
    $stmt = db()->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1 AND id <> ?");
    $stmt->execute([$except_id ?? 0]);
    return (int) $stmt->fetchColumn();
}

$errors = [];

if (is_post()) {
    csrf_check();

    // --- Formdan gelen değerler ---
    $user['username']  = post_str('username');
    $user['full_name'] = post_full_name();
    $user['email']     = post_str('email');
    $user['role']      = post_str('role');
    $user['center_id'] = post_int('center_id');
    $user['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['password_confirm'] ?? '');

    // --- Sunucu tarafı doğrulama (tarayıcıdaki kontrollere güvenilmez) ---
    if (!preg_match('/^[A-Za-z0-9._-]{3,60}$/', $user['username'])) {
        $errors['username'] = at('users.err_username');
    } else {
        $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?');
        $stmt->execute([$user['username'], $id ?? 0]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors['username'] = at('users.err_username_taken');
        }
    }
    if (!full_name_ok($user['full_name'])) {
        $errors['full_name'] = at('users.err_full_name');
    }
    if (!filter_var($user['email'], FILTER_VALIDATE_EMAIL) || strlen($user['email']) > 190) {
        $errors['email'] = at('users.err_email');
    }
    if (!in_array($user['role'], ['admin', 'editor'], true)) {
        $errors['role'] = at('users.err_role');
        $user['role'] = 'editor';
    }
    if ($user['role'] === 'editor') {
        if (!in_array($user['center_id'], $center_ids, true)) {
            $errors['center_id'] = at('users.err_center');
        }
    } else {
        $user['center_id'] = null;           // admin bir merkeze bağlı değildir
    }

    // Kendini kilitleme koruması
    if ($is_self && $user['role'] !== 'admin') {
        $errors['role'] = at('users.err_self_role');
    }
    if ($is_self && !$user['is_active']) {
        $errors['is_active'] = at('users.err_self_inactive');
    }
    // Aktif bir admin, rolü/durumu değişip admin olmaktan çıkıyorsa: başka aktif admin kalmalı
    if (!$is_new && empty($errors['role']) && empty($errors['is_active'])) {
        $stmt = db()->prepare('SELECT role, is_active FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $before = $stmt->fetch();
        $was_active_admin = $before['role'] === 'admin' && (int) $before['is_active'] === 1;
        $stays_active_admin = $user['role'] === 'admin' && $user['is_active'] === 1;
        if ($was_active_admin && !$stays_active_admin && other_active_admins((int) $id) === 0) {
            $errors['role'] = at('users.err_last_admin');
        }
    }

    // Şifre: yeni kullanıcıda zorunlu, düzenlemede boşsa değişmez.
    // Güvenlik: admin KENDİ şifresini burada değiştiremez (mevcut şifre sorulmadan
    // değişmesin diye); bunun için Change password sayfası var.
    if ($is_self && $password !== '') {
        $errors['password'] = at('users.err_self_password');
    } elseif ($is_new || $password !== '') {
        $problem = password_problem($password, $confirm);
        if ($problem !== null) {
            $errors['password'] = $problem;
        }
    }

    if (!$errors) {
        if ($is_new) {
            $stmt = db()->prepare(
                'INSERT INTO users (username, full_name, password_hash, email, role, center_id, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $user['username'], $user['full_name'], make_password_hash($password), $user['email'],
                $user['role'], $user['center_id'], $user['is_active'],
            ]);
            flash('success', at('users.created'));
        } else {
            // Bilgiler ve (girildiyse) yeni şifre birlikte kaydedilir: biri başarısız olursa hiçbiri
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare(
                    'UPDATE users SET username = ?, full_name = ?, email = ?, role = ?, center_id = ?, is_active = ? WHERE id = ?'
                );
                $stmt->execute([$user['username'], $user['full_name'], $user['email'], $user['role'], $user['center_id'], $user['is_active'], $id]);
                if ($password !== '') {
                    // Şifre değişince o kullanıcının açık oturumları kendiliğinden düşer (bkz. current_user)
                    set_user_password((int) $id, $password);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;                      // hata log'a yazılır, kullanıcı genel hata sayfası görür
            }
            flash('success', at('users.updated'));
        }
        redirect('admin/users');
    }
}

$title = $is_new ? at('users.new') : at('users.edit');
require __DIR__ . '/templates/top.php';
?>
<p><a class="admin-back" href="<?= e(url('admin/users')) ?>"><?= admin_icon('back') ?><?= e(at('users.title')) ?></a></p>
<h1 class="h3 mb-3"><?= e($title) ?></h1>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert"><?= e(at('common.fix_errors')) ?></div>
<?php endif; ?>

<form method="post" class="admin-form" novalidate
      action="<?= e(url($is_new ? 'admin/users/new' : 'admin/users/' . (int) $id)) ?>">
    <?= csrf_field() ?>
    <?= required_legend() ?>

    <div class="mb-3">
        <label class="form-label" for="full_name"><?= e(at('users.full_name')) ?><?= required_mark() ?></label>
        <input class="form-control<?= invalid_class($errors, 'full_name') ?>" id="full_name" name="full_name"
               value="<?= e($user['full_name']) ?>" required maxlength="100" autocomplete="off"
               aria-describedby="full_name-help" data-live="full_name">
        <div class="form-text" id="full_name-help"><?= e(at('users.full_name_help')) ?></div>
        <?= field_error($errors, 'full_name') ?>
    </div>

    <div class="mb-3">
        <label class="form-label" for="username"><?= e(at('users.username')) ?><?= required_mark() ?></label>
        <input class="form-control<?= invalid_class($errors, 'username') ?>" id="username" name="username"
               value="<?= e($user['username']) ?>" required maxlength="60" autocomplete="off" data-live="username"
               aria-describedby="username-help">
        <div class="form-text" id="username-help"><?= e(at('users.username_help')) ?></div>
        <?= field_error($errors, 'username') ?>
    </div>

    <div class="mb-3">
        <label class="form-label" for="email"><?= e(at('users.email')) ?><?= required_mark() ?></label>
        <input class="form-control<?= invalid_class($errors, 'email') ?>" id="email" name="email" type="email"
               value="<?= e($user['email']) ?>" required maxlength="190" aria-describedby="email-help" data-live="email">
        <div class="form-text" id="email-help"><?= e(at('users.email_help')) ?></div>
        <?= field_error($errors, 'email') ?>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label class="form-label" for="role"><?= e(at('users.role')) ?><?= required_mark() ?></label>
            <select class="form-select<?= invalid_class($errors, 'role') ?>" id="role" name="role" data-role-select>
                <?php foreach (['editor', 'admin'] as $r): ?>
                    <option value="<?= e($r) ?>"<?= $user['role'] === $r ? ' selected' : '' ?>><?= e(at('role.' . $r)) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'role') ?>
        </div>
        <div class="col-md-6" data-center-field>
            <label class="form-label" for="center_id"><?= e(at('users.center')) ?><?= required_mark() ?></label>
            <select class="form-select<?= invalid_class($errors, 'center_id') ?>" id="center_id" name="center_id"
                    aria-describedby="center-help">
                <option value=""><?= e(at('users.choose_center')) ?></option>
                <?php foreach ($centers as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"<?= (int) $user['center_id'] === (int) $c['id'] ? ' selected' : '' ?>>
                        <?= e($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="form-text" id="center-help"><?= e(at('users.center_help')) ?></div>
            <?= field_error($errors, 'center_id') ?>
        </div>
    </div>

    <div class="form-check mb-3">
        <input class="form-check-input<?= invalid_class($errors, 'is_active') ?>" type="checkbox" id="is_active"
               name="is_active" value="1"<?= $user['is_active'] ? ' checked' : '' ?>>
        <label class="form-check-label" for="is_active"><?= e(at('users.active')) ?></label>
        <?= field_error($errors, 'is_active') ?>
    </div>

    <fieldset class="admin-fieldset mb-3">
        <legend class="h6"><?= e($is_new ? at('users.password') : at('users.password_edit')) ?></legend>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="password"><?= e($is_new ? at('users.password') : at('users.password_edit')) ?><?= $is_new ? required_mark() : '' ?></label>
                <input class="form-control<?= invalid_class($errors, 'password') ?>" id="password" name="password"
                       type="password" autocomplete="new-password" aria-describedby="password-help" data-live="password"<?= $is_new ? ' required' : ' data-live-optional' ?>>
                <?= field_error($errors, 'password') ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="password_confirm"><?= e(at('users.password_confirm')) ?><?= $is_new ? required_mark() : '' ?></label>
                <input class="form-control" id="password_confirm" name="password_confirm" type="password"
                       autocomplete="new-password" data-live="confirm">
            </div>
        </div>
        <div class="form-text" id="password-help">
            <?= e($is_new ? at('users.password_new_help', ['n' => PASSWORD_MIN_LENGTH]) : at('users.password_edit_help')) ?>
        </div>
    </fieldset>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-accent"><?= e(at('common.save')) ?></button>
        <a class="btn btn-outline-secondary" href="<?= e(url('admin/users')) ?>"><?= e(at('common.cancel')) ?></a>
    </div>
</form>
<?php require __DIR__ . '/templates/bottom.php';
