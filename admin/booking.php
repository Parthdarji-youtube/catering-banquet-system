<?php
require '../includes/auth.php';
require_role('admin');
$b = booking((int)param('id')) ?? not_found();
$self = 'admin/booking.php?id=' . $b['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = input('action');
    try {
        if ($a === 'status') {
            set_booking_status((int)$b['id'], input('status'));
            back($self, 'Booking status updated.');
        }
        if ($a === 'quote') {
            db()->beginTransaction();
            $cur = row('SELECT status FROM bookings WHERE id=? FOR UPDATE', [$b['id']]);
            $qt = row('SELECT * FROM quotations WHERE booking_id=?', [$b['id']]);
            if (!in_array($cur['status'], ['pending', 'approved'], true) || ($qt && $qt['status'] === 'approved')) throw new RuntimeException('This quotation can no longer be changed.');
            $rent = input('hall_rent');
            $plate = input('price_per_plate');
            if (!is_numeric($rent) || !is_numeric($plate) || $rent < 0 || $plate <= 0 || $rent > 99999999 || $plate > 999999) throw new RuntimeException('Enter valid hall rent and plate price.');
            $items = [];
            foreach ((array)($_POST['desc'] ?? []) as $n => $desc) {
                $amt = $_POST['amt'][$n] ?? '';
                $desc = trim((string)$desc);
                if ($desc === '' && $amt === '') continue;
                if ($desc === '' || !is_numeric($amt) || $amt < 0 || $amt > 99999999) throw new RuntimeException('Each additional charge needs a description and amount.');
                $items[] = [mb_substr($desc, 0, 150), round((float)$amt, 2)];
            }
            $catering = round($b['guest_count'] * (float)$plate, 2);
            $extra = array_sum(array_column($items, 1));
            $final = round($catering + (float)$rent + $extra, 2);
            if ($qt) q('DELETE FROM quotations WHERE id=?', [$qt['id']]);
            q("INSERT INTO quotations (booking_id,guest_count,price_per_plate,catering_total,hall_rent,additional_total,final_total,notes,status) VALUES (?,?,?,?,?,?,?,?,'sent')",
                [$b['id'], $b['guest_count'], $plate, $catering, $rent, $extra, $final, mb_substr(input('notes'), 0, 500)]);
            $qid = db()->lastInsertId();
            foreach ($items as [$d, $amt]) q('INSERT INTO quotation_items (quotation_id,description,amount) VALUES (?,?,?)', [$qid, $d, $amt]);
            db()->commit();
            back($self, 'Quotation sent to the client.');
        }
        if ($a === 'pay') {
            $amt = input('amount'); $date = input('payment_date'); $method = input('method'); $ref = mb_substr(input('ref'), 0, 100);
            db()->beginTransaction();
            $cur = row('SELECT status FROM bookings WHERE id=? FOR UPDATE', [$b['id']]);
            $m = money_summary((int)$b['id']);
            if (!in_array($cur['status'], ['pending', 'approved', 'confirmed', 'completed'], true) || $m['total'] <= 0) throw new RuntimeException('Payments need an active booking with an approved quotation.');
            if (!is_numeric($amt) || $amt <= 0 || round((float)$amt, 2) > $m['due']) throw new RuntimeException('Amount must be above 0 and not more than the balance.');
            if (!valid_date($date) || $date > today() || !in_array($method, PAY_METHODS, true)) throw new RuntimeException('Enter a valid date and method.');
            if ($method !== 'Cash' && $ref === '') throw new RuntimeException('Transaction reference is required for non-cash payments.');
            if ($ref !== '' && val('SELECT COUNT(*) FROM advance_payments WHERE transaction_ref=?', [$ref])) throw new RuntimeException('That transaction reference is already recorded.');
            q('INSERT INTO advance_payments (booking_id,amount,payment_date,method,transaction_ref) VALUES (?,?,?,?,?)', [$b['id'], round((float)$amt, 2), $date, $method, $ref === '' ? null : $ref]);
            db()->commit();
            back($self, 'Payment recorded.');
        }
    } catch (RuntimeException $ex) {
        if (db()->inTransaction()) db()->rollBack();
        if ($ex instanceof PDOException) throw $ex;
        back($self, $ex->getMessage(), 'danger');
    }
    redirect($self);
}
$dash = true; $title = 'Manage Booking';
include '../includes/header.php';
echo '<p>Client: <b>' . e($b['client']) . '</b> (' . e($b['email']) . ')</p>';
include '../includes/booking_summary.php';
$next = ['pending' => ['approved' => 'success', 'rejected' => 'danger', 'cancelled' => 'secondary'], 'approved' => ['confirmed' => 'success', 'rejected' => 'danger', 'cancelled' => 'secondary'], 'confirmed' => ['completed' => 'primary', 'cancelled' => 'secondary']][$b['status']] ?? [];
$labels = ['approved' => 'Approve request', 'rejected' => 'Reject', 'confirmed' => 'Confirm booking', 'cancelled' => 'Cancel booking', 'completed' => 'Mark completed'];
$items = $qt ? rows('SELECT * FROM quotation_items WHERE quotation_id=?', [$qt['id']]) : [];
?>
<form method="post" class="d-flex flex-wrap gap-2 mb-3"><?= csrf() ?><input type="hidden" name="action" value="status">
<?php foreach ($next as $s => $c): ?><button class="btn btn-<?= $c ?>" name="status" value="<?= $s ?>" data-confirm="<?= $labels[$s] ?>?"><?= $labels[$s] ?></button><?php endforeach; ?>
<?php if ($m['total'] > 0 && $m['due'] > 0 && !in_array($b['status'], ['rejected', 'cancelled'], true)): ?><button type="button" class="btn btn-gold ms-auto" data-bs-toggle="modal" data-bs-target="#pay">Record payment</button><?php endif; ?>
</form>
<?php if (in_array($b['status'], ['pending', 'approved'], true) && (!$qt || $qt['status'] !== 'approved')): ?>
<form method="post" class="card p-3"><?= csrf() ?><input type="hidden" name="action" value="quote">
 <h2 class="h5"><?= $qt ? 'Revise' : 'Prepare' ?> quotation (<?= $b['guest_count'] ?> guests)</h2>
 <div class="row g-2">
  <div class="col-md-6"><label class="form-label">Price per plate (₹)</label><input class="form-control" type="number" step="0.01" min="1" name="price_per_plate" value="<?= e($qt['price_per_plate'] ?? $b['price_per_plate']) ?>" required></div>
  <div class="col-md-6"><label class="form-label">Hall rent (₹)</label><input class="form-control" type="number" step="0.01" min="0" name="hall_rent" value="<?= e($qt['hall_rent'] ?? $b['rent']) ?>" required></div>
  <?php for ($i = 0; $i < max(3, count($items) + 1); $i++): ?>
   <div class="col-8"><input class="form-control" name="desc[]" maxlength="150" placeholder="Additional charge (e.g. Decoration)" value="<?= e($items[$i]['description'] ?? '') ?>"></div>
   <div class="col-4"><input class="form-control" type="number" step="0.01" min="0" name="amt[]" placeholder="Amount" value="<?= e($items[$i]['amount'] ?? '') ?>"></div>
  <?php endfor; ?>
  <div class="col-12"><input class="form-control" name="notes" maxlength="500" placeholder="Notes" value="<?= e($qt['notes'] ?? '') ?>"></div>
  <div class="col-12"><button class="btn btn-primary">Calculate &amp; send to client</button></div>
 </div>
</form>
<?php endif; ?>
<div class="modal fade" id="pay" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content"><?= csrf() ?><input type="hidden" name="action" value="pay">
 <div class="modal-header"><h2 class="modal-title h5">Record advance payment</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body">
  <input class="form-control mb-2" type="number" step="0.01" min="1" max="<?= $m['due'] ?>" name="amount" placeholder="Amount (balance <?= $m['due'] ?>)" required>
  <input class="form-control mb-2" type="date" name="payment_date" max="<?= today() ?>" value="<?= today() ?>" required>
  <select class="form-select mb-2" name="method"><?php foreach (PAY_METHODS as $p): ?><option><?= $p ?></option><?php endforeach; ?></select>
  <input class="form-control" name="ref" maxlength="100" placeholder="Transaction reference (required unless cash)">
 </div><div class="modal-footer"><button class="btn btn-primary">Save payment</button></div></form></div></div>
<?php include '../includes/footer.php'; ?>
