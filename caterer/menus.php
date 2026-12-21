<?php
require '../includes/auth.php';
$u = require_role('caterer');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $m = row('SELECT * FROM catering_menus WHERE id=? AND caterer_id=?', [(int)input('id'), $u['id']]) ?? not_found();
    if (val('SELECT COUNT(*) FROM bookings WHERE menu_id=?', [$m['id']]) || val('SELECT COUNT(*) FROM tasting_sessions WHERE menu_id=?', [$m['id']])) {
        q('UPDATE catering_menus SET is_active=0 WHERE id=?', [$m['id']]);
        back('caterer/menus.php', 'Menu is used in bookings or tastings, so it was hidden instead of deleted.', 'warning');
    }
    q('DELETE FROM catering_menus WHERE id=?', [$m['id']]);
    delete_upload($m['image']);
    back('caterer/menus.php', 'Menu deleted.');
}
$list = rows('SELECT m.*, (SELECT COUNT(*) FROM menu_items i WHERE i.menu_id=m.id) items FROM catering_menus m WHERE caterer_id=? ORDER BY name', [$u['id']]);
$dash = true; $title = 'Catering Menus';
include '../includes/header.php';
?>
<div class="d-flex gap-2 mb-3"><input class="form-control" placeholder="Search..." data-search="#t"><a class="btn btn-primary text-nowrap" href="<?= url('caterer/menu_form.php') ?>">+ Add menu</a></div>
<div class="card table-responsive"><table class="table mb-0" id="t"><thead><tr><th></th><th>Name</th><th>Type</th><th>Per plate</th><th>Items</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $m): ?><tr><td><img class="thumb" src="<?= img($m['image']) ?>" alt=""></td><td><?= e($m['name']) ?></td><td><?= $m['menu_type'] === 'veg' ? 'Veg' : 'Non-Veg' ?></td><td><?= money($m['price_per_plate']) ?></td><td><?= $m['items'] ?></td><td><?= badge($m['is_active'] ? 'active' : 'inactive') ?></td>
<td><form method="post" class="d-flex gap-1"><?= csrf() ?><input type="hidden" name="id" value="<?= $m['id'] ?>"><a class="btn btn-sm btn-primary" href="<?= url('caterer/menu_form.php?id=' . $m['id']) ?>">Edit &amp; items</a><button class="btn btn-sm btn-outline-danger" data-confirm="Delete this menu?">Delete</button></form></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php include '../includes/footer.php'; ?>
