<?php
require '../includes/auth.php';
require_role('admin');
$stats = [
    'Total clients' => val("SELECT COUNT(*) FROM users WHERE role='client'"),
    'Total caterers' => val("SELECT COUNT(*) FROM users WHERE role='caterer'"),
    'Banquet halls' => val('SELECT COUNT(*) FROM banquet_halls'),
    'Total bookings' => val('SELECT COUNT(*) FROM bookings'),
    'Pending bookings' => val("SELECT COUNT(*) FROM bookings WHERE status='pending'"),
    'Confirmed bookings' => val("SELECT COUNT(*) FROM bookings WHERE status='confirmed'"),
    'Total quotations' => val('SELECT COUNT(*) FROM quotations'),
    'Advance payments' => money(val('SELECT COALESCE(SUM(amount),0) FROM advance_payments')),
];
$recent = rows('SELECT b.*, u.name client, h.name hall FROM bookings b JOIN users u ON u.id=b.client_id JOIN banquet_halls h ON h.id=b.hall_id ORDER BY b.id DESC LIMIT 6');
$dash = true; $title = 'Admin Dashboard';
include '../includes/header.php';
?>
<div class="row g-3 mb-4"><?php foreach ($stats as $k => $v): ?><div class="col-sm-6 col-xl-3"><div class="card stat p-3"><?= $k ?><b><?= $v ?></b></div></div><?php endforeach; ?></div>
<h2 class="h5">Recent bookings</h2>
<div class="card table-responsive"><table class="table mb-0"><tbody><?php foreach ($recent as $b): ?><tr><td><a href="<?= url('admin/booking.php?id=' . $b['id']) ?>"><?= e($b['event_name']) ?></a></td><td><?= e($b['client']) ?></td><td><?= e($b['hall']) ?></td><td><?= nice_date($b['event_date']) ?></td><td><?= badge($b['status']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php include '../includes/footer.php'; ?>
