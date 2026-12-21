<?php
require '../includes/auth.php';
$u = require_role('client');
$stats = [
    'My bookings' => val('SELECT COUNT(*) FROM bookings WHERE client_id=?', [$u['id']]),
    'Confirmed' => val("SELECT COUNT(*) FROM bookings WHERE client_id=? AND status='confirmed'", [$u['id']]),
    'Quotes awaiting you' => val("SELECT COUNT(*) FROM quotations q JOIN bookings b ON b.id=q.booking_id WHERE b.client_id=? AND q.status='sent' AND b.status IN ('pending','approved')", [$u['id']]),
    'Total advance paid' => money(val('SELECT COALESCE(SUM(p.amount),0) FROM advance_payments p JOIN bookings b ON b.id=p.booking_id WHERE b.client_id=?', [$u['id']])),
];
$dash = true; $title = 'Client Dashboard';
include '../includes/header.php';
?>
<div class="row g-3 mb-4"><?php foreach ($stats as $k => $v): ?><div class="col-sm-6 col-xl-3"><div class="card stat p-3"><?= $k ?><b><?= $v ?></b></div></div><?php endforeach; ?></div>
<a class="btn btn-primary" href="<?= url('halls.php') ?>">Search halls</a> <a class="btn btn-gold" href="<?= url('client/book.php') ?>">Book an event</a>
<?php include '../includes/footer.php'; ?>
