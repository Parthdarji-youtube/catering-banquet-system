<?php
require '../includes/auth.php';
$u = require_role('client');
$d = ['hall_id' => param('hall_id'), 'menu_id' => '', 'event_name' => '', 'event_type' => 'Wedding', 'event_date' => param('date'), 'shift' => param('shift'),
    'guest_count' => '', 'requirements' => '', 'contact_name' => $u['name'], 'contact_phone' => $u['phone'], 'contact_email' => $u['email']];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($d as $k => $v) $d[$k] = input($k);
    $len = fn($k, $min, $max) => mb_strlen($d[$k]) >= $min && mb_strlen($d[$k]) <= $max;
    if (!$len('event_name', 3, 150)) $errors[] = 'Event name must be 3 to 150 characters.';
    if (!in_array($d['event_type'], EVENT_TYPES, true)) $errors[] = 'Choose an event type.';
    if (!valid_date($d['event_date']) || $d['event_date'] <= today() || $d['event_date'] > date('Y-m-d', strtotime('+2 years'))) $errors[] = 'Event date must be in the future (within 2 years).';
    if (!isset(SHIFTS[$d['shift']])) $errors[] = 'Choose a shift.';
    if (!ctype_digit($d['guest_count']) || $d['guest_count'] < 10 || $d['guest_count'] > 100000) $errors[] = 'Guest count must be at least 10.';
    if (!(int)$d['hall_id'] || !(int)$d['menu_id']) $errors[] = 'Select a hall and a menu.';
    if (!$len('contact_name', 3, 100)) $errors[] = 'Enter a contact name.';
    if (!preg_match('/^[6-9]\d{9}$/', $d['contact_phone'])) $errors[] = 'Enter a valid 10-digit mobile number.';
    if (!filter_var($d['contact_email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid contact email.';
    if (!$len('requirements', 0, 1000)) $errors[] = 'Special requirements are too long.';
    if (!$errors) {
        try {
            $id = create_booking($u['id'], $d);
            back("client/booking.php?id=$id", 'Request submitted. The slot is held for you until the admin responds.');
        } catch (RuntimeException $ex) {
            if ($ex instanceof PDOException) throw $ex;
            $errors[] = $ex->getMessage();
        }
    }
}
$halls = rows('SELECT id,name,capacity FROM banquet_halls WHERE is_active=1 ORDER BY name');
$menus = rows('SELECT id,name,menu_type,price_per_plate FROM catering_menus WHERE is_active=1 ORDER BY name');
$dash = true; $title = 'Request Quote & Book';
include '../includes/header.php';
$f = fn($k) => e($d[$k]);
?>
<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" class="card p-4" id="bookingForm" data-api="<?= url('api/availability.php') ?>"><?= csrf() ?><div class="row g-3">
 <div class="col-md-6"><label class="form-label">Event name</label><input class="form-control" name="event_name" value="<?= $f('event_name') ?>" required minlength="3" maxlength="150"></div>
 <div class="col-md-6"><label class="form-label">Event type</label><select class="form-select" name="event_type"><?php foreach (EVENT_TYPES as $t): ?><option <?= $d['event_type'] === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
 <div class="col-md-6"><label class="form-label">Banquet hall</label><select class="form-select" name="hall_id" required><option value="">Select</option><?php foreach ($halls as $h): ?><option value="<?= $h['id'] ?>" <?= $d['hall_id'] == $h['id'] ? 'selected' : '' ?>><?= e($h['name']) ?> (max <?= $h['capacity'] ?>)</option><?php endforeach; ?></select></div>
 <div class="col-md-6"><label class="form-label">Catering menu</label><select class="form-select" name="menu_id" required><option value="">Select</option><?php foreach ($menus as $m): ?><option value="<?= $m['id'] ?>" <?= $d['menu_id'] == $m['id'] ? 'selected' : '' ?>><?= e($m['name']) ?> — <?= $m['menu_type'] === 'veg' ? 'Veg' : 'Non-Veg' ?>, <?= money($m['price_per_plate']) ?></option><?php endforeach; ?></select></div>
 <div class="col-md-4"><label class="form-label">Event date</label><input class="form-control" type="date" name="event_date" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= $f('event_date') ?>" required></div>
 <div class="col-md-4"><label class="form-label">Shift</label><select class="form-select" name="shift" required><option value="">Select</option><?php foreach (SHIFTS as $k => $v): ?><option value="<?= $k ?>" <?= $d['shift'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
 <div class="col-md-4"><label class="form-label">Guest count</label><input class="form-control" type="number" min="10" name="guest_count" value="<?= $f('guest_count') ?>" required></div>
 <div class="col-12"><div id="avail"></div></div>
 <div class="col-md-4"><label class="form-label">Contact name</label><input class="form-control" name="contact_name" value="<?= $f('contact_name') ?>" required></div>
 <div class="col-md-4"><label class="form-label">Mobile</label><input class="form-control" name="contact_phone" value="<?= $f('contact_phone') ?>" required pattern="[6-9][0-9]{9}"></div>
 <div class="col-md-4"><label class="form-label">Email</label><input class="form-control" type="email" name="contact_email" value="<?= $f('contact_email') ?>" required></div>
 <div class="col-12"><label class="form-label">Special requirements</label><textarea class="form-control" name="requirements" maxlength="1000"><?= $f('requirements') ?></textarea></div>
 <div class="col-12"><button type="submit" class="btn btn-primary">Submit request</button></div>
</div></form>
<?php include '../includes/footer.php'; ?>
