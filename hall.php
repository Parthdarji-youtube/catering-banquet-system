<?php
require 'includes/auth.php';
$h = row('SELECT * FROM banquet_halls WHERE id=? AND is_active=1', [(int)param('id')]) ?? not_found();
$images = rows('SELECT path FROM hall_images WHERE hall_id=?', [$h['id']]);
$amen = rows('SELECT name FROM hall_amenities WHERE hall_id=?', [$h['id']]);
$menus = rows('SELECT * FROM catering_menus WHERE is_active=1 ORDER BY price_per_plate');
$menus = array_filter($menus, fn($m) => $h[$m['menu_type'] === 'veg' ? 'serves_veg' : 'serves_nonveg']);
$taken = [];
foreach (rows('SELECT event_date,shift FROM hall_availability WHERE hall_id=? AND event_date>=?', [$h['id'], today()]) as $a) $taken[$a['event_date']][$a['shift']] = 1;
$title = $h['name'];
include 'includes/header.php';
?>
<div class="container py-4">
<div class="row g-4">
 <div class="col-lg-7">
  <div id="gal" class="carousel slide card" data-bs-ride="carousel"><div class="carousel-inner">
   <?php foreach (array_merge([['path' => $h['image']]], $images) as $n => $i): ?>
    <div class="carousel-item <?= $n ? '' : 'active' ?>"><img src="<?= img($i['path']) ?>" class="d-block w-100" style="height:400px;object-fit:cover" alt=""></div>
   <?php endforeach; ?></div>
   <button class="carousel-control-prev" data-bs-target="#gal" data-bs-slide="prev" aria-label="Previous"><span class="carousel-control-prev-icon"></span></button>
   <button class="carousel-control-next" data-bs-target="#gal" data-bs-slide="next" aria-label="Next"><span class="carousel-control-next-icon"></span></button>
  </div>
 </div>
 <div class="col-lg-5"><h1><?= e($h['name']) ?></h1>
  <p><i class="bi bi-geo-alt"></i> <?= e($h['location']) ?></p><p><?= nl2br(e($h['description'])) ?></p>
  <p>Maximum capacity: <b><?= (int)$h['capacity'] ?> guests</b><br>Hall rent: <b><?= money($h['rent']) ?></b> per shift</p>
  <p><?php foreach ($amen as $a): ?><span class="badge text-bg-light border me-1">✓ <?= e($a['name']) ?></span><?php endforeach; ?></p>
  <a class="btn btn-gold btn-lg" href="<?= url('client/book.php?hall_id=' . $h['id']) ?>">Request quote &amp; book</a>
 </div>
</div>
<h2 class="h4 mt-5">Catering options</h2>
<div class="row g-3"><?php foreach ($menus as $m): ?><div class="col-md-4"><div class="card p-3 h-100">
 <span><span class="badge text-bg-<?= $m['menu_type'] === 'veg' ? 'success' : 'danger' ?>"><?= $m['menu_type'] === 'veg' ? 'Veg' : 'Non-Veg' ?></span></span>
 <b class="mt-2"><?= e($m['name']) ?></b><small><?= e($m['description']) ?></small><b><?= money($m['price_per_plate']) ?> / plate</b></div></div><?php endforeach; ?></div>
<div class="row g-4 mt-3">
 <div class="col-lg-6"><h2 class="h4">Floor plan</h2><?php if ($h['floor_plan']): ?><img class="img-fluid card" src="<?= img($h['floor_plan']) ?>" alt="Floor plan"><?php else: ?><p class="text-muted">Not uploaded yet.</p><?php endif; ?></div>
 <div class="col-lg-6"><h2 class="h4">Availability (next 30 days)</h2><div class="card" style="max-height:420px;overflow:auto"><table class="table table-sm slots mb-0"><thead><tr><th>Date</th><th>Morning</th><th>Evening</th></tr></thead><tbody>
 <?php for ($i = 1; $i <= 30; $i++): $d = date('Y-m-d', strtotime("+$i day")); ?><tr><td><?= date('D, d M', strtotime($d)) ?></td>
  <?php foreach (SHIFTS as $s => $label): ?><td><?= isset($taken[$d][$s]) ? '<span class="badge text-bg-danger">Unavailable</span>' : '<a class="badge text-bg-success text-decoration-none" href="' . url("client/book.php?hall_id={$h['id']}&date=$d&shift=$s") . '">Available</a>' ?></td><?php endforeach; ?></tr>
 <?php endfor; ?></tbody></table></div></div>
</div></div>
<?php include 'includes/footer.php'; ?>
