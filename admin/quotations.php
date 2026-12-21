<?php
require '../includes/auth.php';
require_role('admin');
$req = rows("SELECT b.id,b.event_name,b.event_date,u.name client FROM bookings b JOIN users u ON u.id=b.client_id
    WHERE b.status IN ('pending','approved') AND NOT EXISTS (SELECT 1 FROM quotations q WHERE q.booking_id=b.id) ORDER BY b.event_date");
$list = rows('SELECT q.*, b.event_name, u.name client FROM quotations q JOIN bookings b ON b.id=q.booking_id JOIN users u ON u.id=b.client_id ORDER BY q.id DESC');
$dash = true; $title = 'Quotations';
include '../includes/header.php';
?>
<h2 class="h5">Quote requests awaiting preparation</h2>
<div class="card table-responsive mb-4"><table class="table mb-0"><tbody>
<?php foreach ($req as $r): ?><tr><td><?= e($r['event_name']) ?></td><td><?= e($r['client']) ?></td><td><?= nice_date($r['event_date']) ?></td><td><a class="btn btn-sm btn-primary" href="<?= url('admin/booking.php?id=' . $r['id']) ?>">Prepare</a></td></tr><?php endforeach; ?>
<?php if (!$req): ?><tr><td class="text-muted">No pending requests.</td></tr><?php endif; ?></tbody></table></div>
<h2 class="h5">All quotations</h2><input class="form-control mb-3" placeholder="Search..." data-search="#t">
<div class="card table-responsive"><table class="table mb-0" id="t"><thead><tr><th>Event</th><th>Client</th><th>Catering</th><th>Hall rent</th><th>Additional</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $x): ?><tr><td><?= e($x['event_name']) ?></td><td><?= e($x['client']) ?></td><td><?= money($x['catering_total']) ?></td><td><?= money($x['hall_rent']) ?></td><td><?= money($x['additional_total']) ?></td><td><b><?= money($x['final_total']) ?></b></td><td><?= badge($x['status']) ?></td><td><a class="btn btn-sm btn-primary" href="<?= url('admin/booking.php?id=' . $x['booking_id']) ?>">Open</a></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php include '../includes/footer.php'; ?>
