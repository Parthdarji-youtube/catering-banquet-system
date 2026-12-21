<?php /* expects $b */ $qt = row('SELECT * FROM quotations WHERE booking_id=?', [$b['id']]); $m = money_summary((int)$b['id']); ?>
<div class="row g-3 mb-3">
 <div class="col-lg-6"><div class="card p-3 h-100"><h2 class="h5">Booking #<?= $b['id'] ?> <?= badge($b['status']) ?></h2>
  <dl class="row mb-0"><?php foreach (['Event' => $b['event_name'] . ' (' . $b['event_type'] . ')', 'Date' => nice_date($b['event_date']) . ' · ' . SHIFTS[$b['shift']], 'Hall' => $b['hall'] . ', ' . $b['location'],
    'Menu' => $b['menu'], 'Guests' => $b['guest_count'], 'Contact' => $b['contact_name'] . ' · ' . $b['contact_phone'] . ' · ' . $b['contact_email'], 'Requirements' => $b['requirements'] ?: '—'] as $k => $v): ?>
   <dt class="col-4"><?= $k ?></dt><dd class="col-8"><?= e($v) ?></dd><?php endforeach; ?></dl></div></div>
 <div class="col-lg-6"><div class="card p-3 h-100"><h2 class="h5">Quotation <?= $qt ? badge($qt['status']) : '' ?></h2>
 <?php if ($qt): ?><table class="table table-sm mb-2">
   <tr><td>Catering (<?= $qt['guest_count'] ?> × <?= money($qt['price_per_plate']) ?>)</td><td class="text-end"><?= money($qt['catering_total']) ?></td></tr>
   <tr><td>Hall rent</td><td class="text-end"><?= money($qt['hall_rent']) ?></td></tr>
   <?php foreach (rows('SELECT * FROM quotation_items WHERE quotation_id=?', [$qt['id']]) as $i): ?><tr><td><?= e($i['description']) ?></td><td class="text-end"><?= money($i['amount']) ?></td></tr><?php endforeach; ?>
   <tr class="fw-bold"><td>Final total</td><td class="text-end"><?= money($qt['final_total']) ?></td></tr></table>
   <?php if ($qt['notes']): ?><p class="small text-muted"><?= e($qt['notes']) ?></p><?php endif; ?>
 <?php else: ?><p class="text-muted">No quotation has been sent yet.</p><?php endif; ?></div></div>
</div>
<div class="card p-3 mb-3"><h2 class="h5">Payments <?= badge($m['status']) ?></h2>
 <p>Total: <b><?= money($m['total']) ?></b> · Paid: <b><?= money($m['paid']) ?></b> · Remaining: <b><?= money($m['due']) ?></b></p>
 <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Reference</th></tr></thead><tbody>
 <?php foreach (rows('SELECT * FROM advance_payments WHERE booking_id=? ORDER BY payment_date', [$b['id']]) as $p): ?><tr><td><?= nice_date($p['payment_date']) ?></td><td><?= money($p['amount']) ?></td><td><?= e($p['method']) ?></td><td><?= e($p['transaction_ref'] ?: '—') ?></td></tr><?php endforeach; ?>
 </tbody></table></div></div>
