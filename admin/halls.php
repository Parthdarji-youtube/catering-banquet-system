<?php
require '../includes/auth.php';
require_role('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)input('id');
    $h = row('SELECT * FROM banquet_halls WHERE id=?', [$id]) ?? not_found();
    if (input('action') === 'toggle') {
        q('UPDATE banquet_halls SET is_active=? WHERE id=?', [$h['is_active'] ? 0 : 1, $id]);
        back('admin/halls.php', 'Hall availability updated.');
    }
    if (val('SELECT COUNT(*) FROM bookings WHERE hall_id=?', [$id])) {
        q('UPDATE banquet_halls SET is_active=0 WHERE id=?', [$id]);
        back('admin/halls.php', 'Hall has booking history, so it was deactivated instead of deleted.', 'warning');
    }
    $files = array_column(rows('SELECT path FROM hall_images WHERE hall_id=?', [$id]), 'path');
    q('DELETE FROM banquet_halls WHERE id=?', [$id]);
    foreach (array_merge($files, [$h['image'], $h['floor_plan']]) as $p) delete_upload($p);
    back('admin/halls.php', 'Hall deleted.');
}
$list = rows('SELECT * FROM banquet_halls ORDER BY name');
$dash = true; $title = 'Banquet Halls';
include '../includes/header.php';
?>
<div class="d-flex gap-2 mb-3"><input class="form-control" placeholder="Search..." data-search="#t"><a class="btn btn-primary text-nowrap" href="<?= url('admin/hall_form.php') ?>">+ Add hall</a></div>
<div class="card table-responsive"><table class="table mb-0" id="t"><thead><tr><th></th><th>Name</th><th>Location</th><th>Capacity</th><th>Rent</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($list as $h): ?><tr><td><img class="thumb" src="<?= img($h['image']) ?>" alt=""></td><td><?= e($h['name']) ?></td><td><?= e($h['location']) ?></td><td><?= $h['capacity'] ?></td><td><?= money($h['rent']) ?></td><td><?= badge($h['is_active'] ? 'active' : 'inactive') ?></td>
<td><form method="post" class="d-flex gap-1"><?= csrf() ?><input type="hidden" name="id" value="<?= $h['id'] ?>">
 <a class="btn btn-sm btn-primary" href="<?= url('admin/hall_form.php?id=' . $h['id']) ?>">Edit</a>
 <button class="btn btn-sm btn-outline-secondary" name="action" value="toggle"><?= $h['is_active'] ? 'Disable' : 'Enable' ?></button>
 <button class="btn btn-sm btn-outline-danger" name="action" value="delete" data-confirm="Delete this hall?">Delete</button></form></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php include '../includes/footer.php'; ?>
