<?php
require '../includes/auth.php';
require_role('admin');
$s = param('status');
$sql = 'SELECT b.*, u.name client, h.name hall FROM bookings b JOIN users u ON u.id=b.client_id JOIN banquet_halls h ON h.id=b.hall_id';
$statuses = ['pending', 'approved', 'confirmed', 'completed', 'rejected', 'cancelled'];
$list = in_array($s, $statuses, true) ? rows("$sql WHERE b.status=? ORDER BY b.id DESC", [$s]) : rows("$sql ORDER BY b.id DESC");
$dash = true; $title = 'Bookings';
include '../includes/header.php';
?>
<div class="d-flex flex-wrap gap-2 mb-3"><?php foreach (array_merge([''], $statuses) as $x): ?><a class="btn btn-sm btn-<?= $s === $x ? 'primary' : 'outline-secondary' ?>" href="?status=<?= $x ?>"><?= $x ? ucfirst($x) : 'All' ?></a><?php endforeach; ?></div>
<input class="form-control mb-3" placeholder="Search..." data-search="#t">
<div class="card table-responsive"><table class="table mb-0" id="t"><thead><tr><th>#</th><th>Event</th><th>Client</th><th>Hall</th><th>Date</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $b): ?><tr><td><?= $b['id'] ?></td><td><?= e($b['event_name']) ?></td><td><?= e($b['client']) ?></td><td><?= e($b['hall']) ?></td><td><?= nice_date($b['event_date']) ?> · <?= SHIFTS[$b['shift']] ?></td><td><?= badge($b['status']) ?></td><td><a class="btn btn-sm btn-primary" href="<?= url('admin/booking.php?id=' . $b['id']) ?>">Manage</a></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php include '../includes/footer.php'; ?>
