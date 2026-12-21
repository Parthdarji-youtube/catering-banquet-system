<?php
require '../includes/auth.php';
require_role('admin');
$halls = rows('SELECT id,name FROM banquet_halls ORDER BY name');
$hid = (int)(param('hall_id') ?: ($halls[0]['id'] ?? 0));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $self = "admin/availability.php?hall_id=$hid";
    if (input('action') === 'unlock') {
        q("DELETE FROM hall_availability WHERE id=? AND status='locked'", [(int)input('id')]);
        back($self, 'Slot unlocked.');
    }
    $h = (int)input('hall_id'); $d = input('date'); $s = input('shift');
    if (!in_array($h, array_column($halls, 'id'), false) || !valid_date($d) || $d < today() || !isset(SHIFTS[$s])) back($self, 'Choose a hall, date and shift.', 'danger');
    try {
        q("INSERT INTO hall_availability (hall_id,event_date,shift,status,note) VALUES (?,?,?,'locked',?)", [$h, $d, $s, mb_substr(input('note'), 0, 200)]);
    } catch (PDOException $ex) {
        if (!str_starts_with((string)$ex->getCode(), '23')) throw $ex;
        back($self, 'That slot is already booked, held or locked.', 'danger');
    }
    back("admin/availability.php?hall_id=$h", 'Slot locked.');
}
$slots = rows('SELECT a.*, b.event_name FROM hall_availability a LEFT JOIN bookings b ON b.id=a.booking_id WHERE a.hall_id=? AND a.event_date>=? ORDER BY a.event_date,a.shift', [$hid, today()]);
$map = [];
foreach ($slots as $a) $map[$a['event_date']][$a['shift']] = $a['status'];
$dash = true; $title = 'Hall Availability Lock';
include '../includes/header.php';
?>
<div class="d-flex gap-2 mb-3"><form class="flex-grow-1"><select class="form-select" name="hall_id" onchange="this.form.submit()" aria-label="Hall"><?php foreach ($halls as $h): ?><option value="<?= $h['id'] ?>" <?= $h['id'] == $hid ? 'selected' : '' ?>><?= e($h['name']) ?></option><?php endforeach; ?></select></form>
<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#lock">Lock a slot</button></div>
<div class="row g-3">
 <div class="col-lg-7"><h2 class="h5">Booked / held / locked</h2><div class="card table-responsive"><table class="table mb-0"><thead><tr><th>Date</th><th>Shift</th><th>Status</th><th>Detail</th><th></th></tr></thead><tbody>
 <?php foreach ($slots as $a): ?><tr><td><?= nice_date($a['event_date']) ?></td><td><?= SHIFTS[$a['shift']] ?></td><td><?= badge($a['status']) ?></td><td><?= e($a['event_name'] ?? $a['note']) ?></td>
 <td><?php if ($a['status'] === 'locked'): ?><form method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="btn btn-sm btn-outline-success" name="action" value="unlock">Unlock</button></form><?php else: ?><a href="<?= url('admin/booking.php?id=' . $a['booking_id']) ?>">View</a><?php endif; ?></td></tr><?php endforeach; ?>
 <?php if (!$slots): ?><tr><td colspan="5" class="text-muted">Everything is open.</td></tr><?php endif; ?></tbody></table></div></div>
 <div class="col-lg-5"><h2 class="h5">Available dates (30 days)</h2><div class="card" style="max-height:480px;overflow:auto"><table class="table table-sm slots mb-0"><thead><tr><th>Date</th><th>Morning</th><th>Evening</th></tr></thead><tbody>
 <?php for ($i = 1; $i <= 30; $i++): $d = date('Y-m-d', strtotime("+$i day")); ?><tr><td><?= date('d M', strtotime($d)) ?></td><?php foreach (SHIFTS as $s => $x): ?><td><?= isset($map[$d][$s]) ? badge($map[$d][$s]) : '<span class="badge text-bg-success">Free</span>' ?></td><?php endforeach; ?></tr><?php endfor; ?>
 </tbody></table></div></div></div>
<div class="modal fade" id="lock" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content"><?= csrf() ?>
 <div class="modal-header"><h2 class="modal-title h5">Lock a slot</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body"><select class="form-select mb-2" name="hall_id"><?php foreach ($halls as $h): ?><option value="<?= $h['id'] ?>" <?= $h['id'] == $hid ? 'selected' : '' ?>><?= e($h['name']) ?></option><?php endforeach; ?></select>
 <input class="form-control mb-2" type="date" name="date" min="<?= today() ?>" required aria-label="Date"><select class="form-select mb-2" name="shift"><?php foreach (SHIFTS as $k => $v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach; ?></select>
 <input class="form-control" name="note" placeholder="Reason (e.g. Maintenance)" maxlength="200"></div>
 <div class="modal-footer"><button class="btn btn-primary">Lock</button></div></form></div></div>
<?php include '../includes/footer.php'; ?>
