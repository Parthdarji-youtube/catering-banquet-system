<?php
require '../includes/auth.php';
require_role('admin');
$due = rows("SELECT b.id,b.event_name,u.name client,b.status FROM bookings b JOIN users u ON u.id=b.client_id JOIN quotations q ON q.booking_id=b.id AND q.status='approved' WHERE b.status NOT IN ('rejected','cancelled') ORDER BY b.event_date");
$pays = rows('SELECT p.*, b.event_name, u.name client FROM advance_payments p JOIN bookings b ON b.id=p.booking_id JOIN users u ON u.id=b.client_id ORDER BY p.payment_date DESC, p.id DESC');
$dash = true; $title = 'Advance Payments';
include '../includes/header.php';
?>
<h2 class="h5">Balances</h2>
<div class="card table-responsive mb-4"><table class="table mb-0"><thead><tr><th>Booking</th><th>Client</th><th>Total</th><th>Paid</th><th>Remaining</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($due as $b): $m = money_summary((int)$b['id']); ?><tr><td><?= e($b['event_name']) ?></td><td><?= e($b['client']) ?></td><td><?= money($m['total']) ?></td><td><?= money($m['paid']) ?></td><td><?= money($m['due']) ?></td><td><?= badge($m['status']) ?></td><td><a class="btn btn-sm btn-primary" href="<?= url('admin/booking.php?id=' . $b['id']) ?>">Record</a></td></tr><?php endforeach; ?>
</tbody></table></div>
<h2 class="h5">Payment history</h2><input class="form-control mb-3" placeholder="Search..." data-search="#t">
<div class="card table-responsive"><table class="table mb-0" id="t"><thead><tr><th>Date</th><th>Client</th><th>Event</th><th>Amount</th><th>Method</th><th>Reference</th></tr></thead><tbody>
<?php foreach ($pays as $p): ?><tr><td><?= nice_date($p['payment_date']) ?></td><td><?= e($p['client']) ?></td><td><?= e($p['event_name']) ?></td><td><?= money($p['amount']) ?></td><td><?= e($p['method']) ?></td><td><?= e($p['transaction_ref'] ?: '—') ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php include '../includes/footer.php'; ?>
