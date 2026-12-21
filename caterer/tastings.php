<?php
require '../includes/auth.php';
$u = require_role('caterer');
$next = ['pending' => ['approved', 'rejected'], 'approved' => ['completed', 'cancelled']];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $t = row('SELECT * FROM tasting_sessions WHERE id=? AND caterer_id=?', [(int)input('id'), $u['id']]) ?? not_found();
    $s = input('status');
    if (!in_array($s, $next[$t['status']] ?? [], true)) back('caterer/tastings.php', 'That status change is not allowed.', 'danger');
    q('UPDATE tasting_sessions SET status=? WHERE id=?', [$s, $t['id']]);
    back('caterer/tastings.php', "Session $s.");
}
$list = rows('SELECT t.*, m.name menu, c.name client, c.email, c.phone FROM tasting_sessions t JOIN catering_menus m ON m.id=t.menu_id JOIN users c ON c.id=t.client_id WHERE t.caterer_id=? ORDER BY t.id DESC', [$u['id']]);
$dash = true; $title = 'Tasting Sessions';
include '../includes/header.php';
?>
<input class="form-control mb-3" placeholder="Search..." data-search="#t">
<div class="card table-responsive"><table class="table mb-0" id="t"><thead><tr><th>Client</th><th>Menu</th><th>Date &amp; time</th><th>People</th><th>Notes</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($list as $t): ?><tr><td><?= e($t['client']) ?><br><small><?= e($t['phone']) ?> · <?= e($t['email']) ?></small></td><td><?= e($t['menu']) ?></td><td><?= nice_date($t['preferred_date']) ?> <?= substr($t['preferred_time'], 0, 5) ?></td><td><?= $t['attendees'] ?></td><td><?= e($t['notes']) ?></td><td><?= badge($t['status']) ?></td>
<td><form method="post" class="d-flex gap-1"><?= csrf() ?><input type="hidden" name="id" value="<?= $t['id'] ?>"><?php foreach ($next[$t['status']] ?? [] as $s): ?><button class="btn btn-sm btn-outline-primary" name="status" value="<?= $s ?>"><?= ['approved' => 'Approve', 'rejected' => 'Reject', 'completed' => 'Complete', 'cancelled' => 'Cancel'][$s] ?></button><?php endforeach; ?></form></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php include '../includes/footer.php'; ?>
