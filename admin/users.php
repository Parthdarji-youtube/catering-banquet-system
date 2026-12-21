<?php
require '../includes/auth.php';
$me = require_role('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    q("UPDATE users SET is_active=1-is_active WHERE id=? AND role<>'admin'", [(int)input('id')]);
    back('admin/users.php', 'Account status updated.');
}
$role = param('role');
$list = in_array($role, ['client', 'caterer'], true) ? rows('SELECT * FROM users WHERE role=? ORDER BY name', [$role]) : rows('SELECT * FROM users ORDER BY role,name');
$dash = true; $title = 'Users';
include '../includes/header.php';
?>
<div class="d-flex flex-wrap gap-2 mb-3"><?php foreach (['' => 'All', 'client' => 'Clients', 'caterer' => 'Caterers'] as $k => $v): ?><a class="btn btn-<?= $role === $k ? 'primary' : 'outline-secondary' ?>" href="?role=<?= $k ?>"><?= $v ?></a><?php endforeach; ?><input class="form-control w-auto flex-grow-1" placeholder="Search..." data-search="#t"></div>
<div class="card table-responsive"><table class="table mb-0" id="t"><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $u): ?><tr><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['phone']) ?></td><td><?= ucfirst($u['role']) ?></td><td><?= badge($u['is_active'] ? 'active' : 'inactive') ?></td>
<td><?php if ($u['role'] !== 'admin'): ?><form method="post" data-confirm="Change account status?"><?= csrf() ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn btn-sm btn-outline-<?= $u['is_active'] ? 'danger' : 'success' ?>"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php include '../includes/footer.php'; ?>
