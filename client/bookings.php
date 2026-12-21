<?php
require '../includes/auth.php';
$u = require_role('client');
$list = rows('SELECT b.*, h.name hall, m.name menu FROM bookings b JOIN banquet_halls h ON h.id=b.hall_id JOIN catering_menus m ON m.id=b.menu_id WHERE b.client_id=? ORDER BY b.id DESC', [$u['id']]);
$dash = true; $title = 'My Bookings';
include '../includes/header.php';
?>
<input class="form-control mb-3" placeholder="Search..." data-search="#t">
<div class="card table-responsive"><table class="table mb-0" id="t"><thead><tr><th>#</th><th>Event</th><th>Hall</th><th>Date</th><th>Menu</th><th>Guests</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $b): ?><tr><td><?= $b['id'] ?></td><td><?= e($b['event_name']) ?></td><td><?= e($b['hall']) ?></td><td><?= nice_date($b['event_date']) ?> · <?= SHIFTS[$b['shift']] ?></td><td><?= e($b['menu']) ?></td><td><?= $b['guest_count'] ?></td><td><?= badge($b['status']) ?></td>
<td><a class="btn btn-sm btn-primary" href="<?= url('client/booking.php?id=' . $b['id']) ?>">View</a></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="8" class="text-center text-muted">No bookings yet.</td></tr><?php endif; ?>
</tbody></table></div>
<?php include '../includes/footer.php'; ?>
