<?php
require '../includes/auth.php';
$u = require_role('caterer');
include '../includes/caterer_events.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $b) {
    $a = input('action'); $tid = (int)input('task_id');
    if ($a === 'toggle') q("UPDATE event_checklists SET status=CASE WHEN status='pending' THEN 'completed' ELSE 'pending' END WHERE id=? AND booking_id=?", [$tid, $b['id']]);
    if ($a === 'delete') q('DELETE FROM event_checklists WHERE id=? AND booking_id=?', [$tid, $b['id']]);
    if ($a === 'add' && ($t = mb_substr(input('task'), 0, 150)) !== '') q('INSERT INTO event_checklists (booking_id,task) VALUES (?,?)', [$b['id'], $t]);
    back('caterer/checklist.php?id=' . $b['id'], 'Checklist updated.');
}
$tasks = $b ? rows('SELECT * FROM event_checklists WHERE booking_id=? ORDER BY id', [$b['id']]) : [];
$dash = true; $title = 'Event Checklist';
include '../includes/header.php';
event_picker($events, $b);
if ($b): ?>
<div class="card table-responsive mb-3"><table class="table mb-0"><tbody>
<?php foreach ($tasks as $t): ?><tr><td><?= e($t['task']) ?></td><td><?= badge($t['status']) ?></td><td><form method="post" class="d-flex gap-1 justify-content-end"><?= csrf() ?><input type="hidden" name="task_id" value="<?= $t['id'] ?>"><button class="btn btn-sm btn-primary" name="action" value="toggle">Mark <?= $t['status'] === 'pending' ? 'completed' : 'pending' ?></button><button class="btn btn-sm btn-outline-danger" name="action" value="delete" data-confirm="Delete task?">Delete</button></form></td></tr><?php endforeach; ?>
</tbody></table></div>
<form method="post" class="d-flex gap-2"><?= csrf() ?><input class="form-control" name="task" placeholder="New task" required maxlength="150"><button class="btn btn-primary text-nowrap" name="action" value="add">Add task</button></form>
<?php endif; include '../includes/footer.php'; ?>
