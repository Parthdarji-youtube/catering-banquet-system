<?php
require 'includes/auth.php';
$f = [];
foreach (['name', 'location', 'capacity', 'type', 'price', 'date', 'shift'] as $k) $f[$k] = param($k);
$sql = 'SELECT h.* FROM banquet_halls h WHERE h.is_active=1';
$p = [];
if ($f['name'] !== '') { $sql .= ' AND h.name LIKE ?'; $p[] = "%{$f['name']}%"; }
if ($f['location'] !== '') { $sql .= ' AND h.location LIKE ?'; $p[] = "%{$f['location']}%"; }
if ((int)$f['capacity'] > 0) { $sql .= ' AND h.capacity >= ?'; $p[] = (int)$f['capacity']; }
if ($f['type'] === 'veg') $sql .= ' AND h.serves_veg=1';
if ($f['type'] === 'nonveg') $sql .= ' AND h.serves_nonveg=1';
if ((float)$f['price'] > 0) {
    $sql .= " AND EXISTS (SELECT 1 FROM catering_menus m WHERE m.is_active=1 AND m.price_per_plate <= ?
        AND ((m.menu_type='veg' AND h.serves_veg=1) OR (m.menu_type='nonveg' AND h.serves_nonveg=1))"
        . (in_array($f['type'], ['veg', 'nonveg'], true) ? ' AND m.menu_type=?' : '') . ')';
    $p[] = (float)$f['price'];
    if (in_array($f['type'], ['veg', 'nonveg'], true)) $p[] = $f['type'];
}
if (valid_date($f['date'])) {
    if (isset(SHIFTS[$f['shift']])) {
        $sql .= ' AND NOT EXISTS (SELECT 1 FROM hall_availability a WHERE a.hall_id=h.id AND a.event_date=? AND a.shift=?)';
        array_push($p, $f['date'], $f['shift']);
    } else { // at least one shift free
        $sql .= ' AND (SELECT COUNT(*) FROM hall_availability a WHERE a.hall_id=h.id AND a.event_date=?) < 2';
        $p[] = $f['date'];
    }
}
$halls = rows($sql . ' ORDER BY h.name', $p);
$title = 'Search Halls';
include 'includes/header.php';
?>
<div class="container py-4"><h1 class="h2">Find your banquet hall</h1>
<form class="card p-3 my-3"><div class="row g-2">
 <div class="col-md-3"><input class="form-control" name="name" placeholder="Hall name" value="<?= e($f['name']) ?>"></div>
 <div class="col-md-3"><input class="form-control" name="location" placeholder="Location" value="<?= e($f['location']) ?>"></div>
 <div class="col-md-3"><input class="form-control" type="number" min="1" name="capacity" placeholder="Guests" value="<?= e($f['capacity']) ?>"></div>
 <div class="col-md-3"><select class="form-select" name="type"><option value="">Veg / Non-Veg</option><option value="veg" <?= $f['type'] === 'veg' ? 'selected' : '' ?>>Veg</option><option value="nonveg" <?= $f['type'] === 'nonveg' ? 'selected' : '' ?>>Non-Veg</option></select></div>
 <div class="col-md-3"><input class="form-control" type="number" min="1" name="price" placeholder="Max price per plate" value="<?= e($f['price']) ?>"></div>
 <div class="col-md-3"><input class="form-control" type="date" name="date" min="<?= today() ?>" value="<?= e($f['date']) ?>" aria-label="Event date"></div>
 <div class="col-md-3"><select class="form-select" name="shift"><option value="">Any shift</option><?php foreach (SHIFTS as $k => $v): ?><option value="<?= $k ?>" <?= $f['shift'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
 <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary flex-fill">Search</button><a class="btn btn-outline-secondary" href="<?= url('halls.php') ?>">Reset</a></div>
</div></form>
<p class="text-muted"><?= count($halls) ?> hall(s) found</p>
<div class="row g-4">
<?php foreach ($halls as $h): ?>
 <div class="col-md-6 col-lg-4"><div class="card h-100"><img class="card-img-top" src="<?= img($h['image']) ?>" alt=""><div class="card-body">
  <h2 class="h5"><?= e($h['name']) ?></h2><p class="text-muted mb-1"><i class="bi bi-geo-alt"></i> <?= e($h['location']) ?></p>
  <p class="mb-2"><i class="bi bi-people"></i> Up to <?= (int)$h['capacity'] ?> ·
   <?= $h['serves_veg'] ? '<span class="badge text-bg-success">Veg</span>' : '' ?> <?= $h['serves_nonveg'] ? '<span class="badge text-bg-danger">Non-Veg</span>' : '' ?></p>
  <p class="fw-bold"><?= money($h['rent']) ?> <small class="text-muted">per shift</small></p>
  <a class="btn btn-primary" href="<?= url('hall.php?id=' . $h['id']) ?>">View details</a></div></div></div>
<?php endforeach; ?>
</div></div>
<?php include 'includes/footer.php'; ?>
