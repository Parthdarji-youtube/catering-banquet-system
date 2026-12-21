<?php
require '../includes/auth.php';
$u = require_role('caterer');
$id = [$u['id']];
$stats = [
    'My menus' => val('SELECT COUNT(*) FROM catering_menus WHERE caterer_id=?', $id),
    'Confirmed events' => val("SELECT COUNT(*) FROM bookings b JOIN catering_menus m ON m.id=b.menu_id WHERE m.caterer_id=? AND b.status='confirmed'", $id),
    'Pending tastings' => val("SELECT COUNT(*) FROM tasting_sessions WHERE caterer_id=? AND status='pending'", $id),
    'Open tasks' => val("SELECT COUNT(*) FROM event_checklists c JOIN bookings b ON b.id=c.booking_id JOIN catering_menus m ON m.id=b.menu_id WHERE m.caterer_id=? AND b.status='confirmed' AND c.status='pending'", $id),
];
$next = rows("SELECT b.*, m.name menu FROM bookings b JOIN catering_menus m ON m.id=b.menu_id WHERE m.caterer_id=? AND b.status='confirmed' AND b.event_date>=? ORDER BY b.event_date LIMIT 5", [$u['id'], today()]);
$dash = true; $title = 'Caterer Dashboard';
include '../includes/header.php';
?>
<div class="row g-3 mb-4"><?php foreach ($stats as $k => $v): ?><div class="col-sm-6 col-xl-3"><div class="card stat p-3"><?= $k ?><b><?= $v ?></b></div></div><?php endforeach; ?></div>
<h2 class="h5">Upcoming events</h2><div class="card table-responsive"><table class="table mb-0"><tbody><?php foreach ($next as $b): ?><tr><td><?= e($b['event_name']) ?></td><td><?= nice_date($b['event_date']) ?> · <?= SHIFTS[$b['shift']] ?></td><td><?= $b['guest_count'] ?> guests</td><td><?= e($b['menu']) ?></td><td><a href="<?= url('caterer/kitchen.php?id=' . $b['id']) ?>">Prep sheet</a></td></tr><?php endforeach; ?><?php if (!$next): ?><tr><td class="text-muted">No upcoming confirmed events.</td></tr><?php endif; ?></tbody></table></div>
<?php include '../includes/footer.php'; ?>
