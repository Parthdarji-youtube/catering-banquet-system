<?php
require '../includes/auth.php';
$u = require_role('caterer');
include '../includes/caterer_events.php';
$states = ['pending' => 'Pending', 'in_progress' => 'In progress', 'completed' => 'Completed'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $b) {
    foreach ((array)($_POST['status'] ?? []) as $pid => $s) {
        if (is_string($s) && isset($states[$s])) q('UPDATE kitchen_prep_sheets SET status=? WHERE id=? AND booking_id=?', [$s, (int)$pid, $b['id']]);
    }
    back('caterer/kitchen.php?id=' . $b['id'], 'Preparation status updated.');
}
$items = $b ? rows('SELECT * FROM kitchen_prep_sheets WHERE booking_id=? ORDER BY category,item_name', [$b['id']]) : [];
$dash = true; $title = 'Kitchen Preparation Sheet';
include '../includes/header.php';
event_picker($events, $b);
if ($b): ?>
<div class="card p-3 mb-3"><b><?= e($b['event_name']) ?></b><?= nice_date($b['event_date']) ?> · <?= SHIFTS[$b['shift']] ?> · <?= $b['guest_count'] ?> guests · Menu: <?= e($b['menu']) ?></div>
<form method="post"><?= csrf() ?><div class="card table-responsive"><table class="table mb-0"><thead><tr><th>Category</th><th>Food item</th><th>Quantity</th><th>Status</th></tr></thead><tbody>
<?php foreach ($items as $i): ?><tr><td><?= e($i['category']) ?></td><td><?= e($i['item_name']) ?></td><td><?= (float)$i['quantity'] ?> <?= e($i['unit']) ?></td><td><select class="form-select form-select-sm" name="status[<?= $i['id'] ?>]" aria-label="Status"><?php foreach ($states as $k => $v): ?><option value="<?= $k ?>" <?= $i['status'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></td></tr><?php endforeach; ?>
</tbody></table></div><button class="btn btn-primary mt-3">Save status</button> <button type="button" class="btn btn-outline-secondary mt-3" onclick="print()">Print</button></form>
<?php endif; include '../includes/footer.php'; ?>
