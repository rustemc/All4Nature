<?php
// Kullanıcı listesi (/admin/users). Yalnızca site yöneticisi (admin) görür.
// Her satırda rol, merkez, durum ve son giriş zamanı; "Edit" ile user_form.php açılır.
$me     = require_admin();
$title  = at('users.title');
$active = 'users';

$users = db()->query(
    "SELECT u.id, u.username, u.full_name, u.email, u.role, u.is_active, u.last_login_at, ct.name AS center_name
       FROM users u
       LEFT JOIN center_translations ct ON ct.center_id = u.center_id AND ct.lang = 'en'
      ORDER BY u.role, u.username"
)->fetchAll();

require __DIR__ . '/templates/top.php';
?>
<div class="admin-page-head">
    <h1 class="h3 mb-0"><?= e(at('users.title')) ?></h1>
    <a class="btn btn-accent btn-sm admin-btn-icon" href="<?= e(url('admin/users/new')) ?>"><?= admin_icon('plus') ?><?= e(at('users.new')) ?></a>
</div>

<?php if (!$users): ?>
    <p class="admin-empty"><?= e(at('users.none')) ?></p>
<?php else: ?>
    <div class="table-responsive admin-table-wrap">
        <table class="table align-middle admin-table">
            <thead>
            <tr>
                <th scope="col"><?= e(at('users.full_name')) ?></th>
                <th scope="col"><?= e(at('users.role')) ?></th>
                <th scope="col" class="admin-col-center"><?= e(at('users.center')) ?></th>
                <th scope="col"><?= e(at('users.status')) ?></th>
                <th scope="col"><?= e(at('users.last_login')) ?></th>
                <th scope="col"><span class="visually-hidden"><?= e(at('common.edit')) ?></span></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td>
                        <a class="admin-row-link" href="<?= e(url('admin/users/' . (int) $u['id'])) ?>"><?= e(user_display_name($u)) ?></a>
                        <?= (int) $u['id'] === (int) $me['id'] ? '<span class="text-muted small">' . e(at('users.you')) . '</span>' : '' ?>
                        <div class="small text-muted"><?= e(at('users.username')) ?>: <?= e($u['username']) ?> · <?= e($u['email']) ?></div>
                    </td>
                    <td><?= e(at('role.' . $u['role'])) ?></td>
                    <td class="admin-col-center"><?= e($u['role'] === 'admin' ? at('common.all_centers') : ($u['center_name'] ?? '—')) ?></td>
                    <td>
                        <?php if ($u['is_active']): ?>
                            <span class="badge text-bg-success"><?= e(at('users.status_active')) ?></span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary"><?= e(at('users.status_inactive')) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="small text-nowrap"><?= e($u['last_login_at'] === null ? at('common.never') : admin_datetime($u['last_login_at'])) ?></td>
                    <td class="text-end">
                        <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('admin/users/' . (int) $u['id'])) ?>"
                           aria-label="<?= e(at('common.edit') . ' ' . user_display_name($u)) ?>"><?= e(at('common.edit')) ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/templates/bottom.php';
