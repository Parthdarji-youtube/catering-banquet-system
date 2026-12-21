<?php
require '../includes/auth.php';
$u = require_role('client');
$list = rows("SELECT id,event_name,event_date,status FROM bookings WHERE client_id=? ORDER BY id DESC", [$u['id']]);
$pays = rows('SELECT p.*, b.event_name FROM advance_payments p JOIN bookings b ON b.id=p.booking_id WHERE b.client_id=? ORDER BY p.payment_date DESC, p.id DESC', [$u['id']]);
$dash = true; $title = 'Payment History';
include '../includes/header.php';
?>
<div class="card table-responsive mb-4"><table class="table mb-0"><thead><tr><th>Booking</th><th>Total</th><th>Paid</th><th>Remaining</th><th>Status</th></tr></thead><tbody>
<?php foreach ($list as $b): $m = money_summary((int)$b['id']); if (!$m['total'] && !$m['paid']) continue; ?>
<tr><td><a href="<?= url('client/booking.php?id=' . $b['id']) ?>"><?= e($b['event_name']) ?></a> <?= badge($b['status']) ?></td><td><?= money($m['total']) ?></td><td><?= money($m['paid']) ?></td><td><?= money($m['due']) ?></td><td><?= badge($m['status']) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<h2 class="h5">Advance payments</h2>
<div class="card table-responsive"><table class="table mb-0"><thead><tr><th>Date</th><th>Event</th><th>Amount</th><th>Method</th><th>Reference</th></tr></thead><tbody>
<?php foreach ($pays as $p): ?><tr><td><?= nice_date($p['payment_date']) ?></td><td><?= e($p['event_name']) ?></td><td><?= money($p['amount']) ?></td><td><?= e($p['method']) ?></td><td><?= e($p['transaction_ref'] ?: '—') ?></td></tr><?php endforeach; ?>
<?php if (!$pays): ?><tr><td colspan="5" class="text-center text-muted">No payments recorded.</td></tr><?php endif; ?>
</tbody></table></div>
<?php include '../includes/footer.php'; ?>
