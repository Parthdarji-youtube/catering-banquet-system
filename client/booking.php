<?php
require '../includes/auth.php';
$u = require_role('client');
$b = booking((int)param('id'));
if (!$b || $b['client_id'] != $u['id']) not_found();
$self = 'client/booking.php?id=' . $b['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = input('action');
    try {
        if ($a === 'cancel') {
            if (!in_array($b['status'], ['pending', 'approved'], true)) throw new RuntimeException('Please contact the admin to cancel this booking.');
            set_booking_status((int)$b['id'], 'cancelled');
            back($self, 'Booking cancelled and the slot released.');
        }
        if (in_array($a, ['approved', 'rejected'], true)) {
            $n = q("UPDATE quotations SET status=? WHERE booking_id=? AND status='sent'
                AND EXISTS (SELECT 1 FROM bookings WHERE id=? AND status IN ('pending','approved'))", [$a, $b['id'], $b['id']])->rowCount();
            back($self, $n ? "Quotation $a." : 'This quotation can no longer be changed.', $n ? 'success' : 'danger');
        }
    } catch (RuntimeException $ex) {
        if ($ex instanceof PDOException) throw $ex;
        back($self, $ex->getMessage(), 'danger');
    }
    redirect($self);
}
$dash = true; $title = 'Booking Details';
include '../includes/header.php';
include '../includes/booking_summary.php';
?>
<form method="post" class="d-flex gap-2 flex-wrap"><?= csrf() ?>
 <?php if ($qt && $qt['status'] === 'sent' && in_array($b['status'], ['pending', 'approved'], true)): ?>
  <button class="btn btn-success" name="action" value="approved" data-confirm="Approve this quotation?">Approve quotation</button>
  <button class="btn btn-outline-danger" name="action" value="rejected" data-confirm="Reject this quotation?">Reject quotation</button>
 <?php endif; ?>
 <?php if (in_array($b['status'], ['pending', 'approved'], true)): ?><button class="btn btn-outline-secondary" name="action" value="cancel" data-confirm="Cancel this booking?">Cancel booking</button><?php endif; ?>
</form>
<?php include '../includes/footer.php'; ?>
