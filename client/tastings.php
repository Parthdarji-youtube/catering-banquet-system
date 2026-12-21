<?php
require '../includes/auth.php';
$u = require_role('client');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $self = 'client/tastings.php';
    if (input('action') === 'cancel') {
        q("UPDATE tasting_sessions SET status='cancelled' WHERE id=? AND client_id=? AND status IN ('pending','approved')", [(int)input('id'), $u['id']]);
        back($self, 'Tasting session cancelled.');
    }
    $m = row('SELECT id,caterer_id FROM catering_menus WHERE id=? AND is_active=1', [(int)input('menu_id')]);
    $d = input('preferred_date'); $t = input('preferred_time'); $n = (int)input('attendees'); $notes = mb_substr(input('notes'), 0, 500);
    if (!$m || !valid_date($d) || $d <= today() || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t) || $t < '10:00' || $t > '20:00' || $n < 1 || $n > 10) {
        back($self, 'Choose a menu, a future date, a time between 10:00 and 20:00 and 1–10 attendees.', 'danger');
    }
    q('INSERT INTO tasting_sessions (client_id,caterer_id,menu_id,preferred_date,preferred_time,attendees,notes) VALUES (?,?,?,?,?,?,?)',
        [$u['id'], $m['caterer_id'], $m['id'], $d, $t, $n, $notes]);
    back($self, 'Tasting request sent to the caterer.');
}
$menus = rows('SELECT id,name FROM catering_menus WHERE is_active=1 ORDER BY name');
$list = rows('SELECT t.*, m.name menu, c.name caterer FROM tasting_sessions t JOIN catering_menus m ON m.id=t.menu_id JOIN users c ON c.id=t.caterer_id WHERE t.client_id=? ORDER BY t.id DESC', [$u['id']]);
$dash = true; $title = 'Tasting Sessions';
include '../includes/header.php';
?>
<form method="post" class="card p-3 mb-4"><?= csrf() ?><div class="row g-2">
 <div class="col-md-4"><select class="form-select" name="menu_id" required><option value="">Select menu</option><?php foreach ($menus as $m): ?><option value="<?= $m['id'] ?>"><?= e($m['name']) ?></option><?php endforeach; ?></select></div>
 <div class="col-md-3"><input class="form-control" type="date" name="preferred_date" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required aria-label="Date"></div>
 <div class="col-md-3"><input class="form-control" type="time" name="preferred_time" min="10:00" max="20:00" required aria-label="Time"></div>
 <div class="col-md-2"><input class="form-control" type="number" name="attendees" min="1" max="10" placeholder="People" required></div>
 <div class="col-md-10"><input class="form-control" name="notes" maxlength="500" placeholder="Special notes"></div>
 <div class="col-md-2"><button class="btn btn-primary w-100">Request</button></div>
</div></form>
<div class="card table-responsive"><table class="table mb-0"><thead><tr><th>Menu</th><th>Caterer</th><th>When</th><th>People</th><th>Notes</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $t): ?><tr><td><?= e($t['menu']) ?></td><td><?= e($t['caterer']) ?></td><td><?= nice_date($t['preferred_date']) ?> <?= substr($t['preferred_time'], 0, 5) ?></td><td><?= $t['attendees'] ?></td><td><?= e($t['notes']) ?></td><td><?= badge($t['status']) ?></td>
<td><?php if (in_array($t['status'], ['pending', 'approved'], true)): ?><form method="post" data-confirm="Cancel this session?"><?= csrf() ?><input type="hidden" name="id" value="<?= $t['id'] ?>"><button class="btn btn-sm btn-outline-danger" name="action" value="cancel">Cancel</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php include '../includes/footer.php'; ?>
