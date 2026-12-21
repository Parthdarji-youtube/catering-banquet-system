<?php
require 'includes/auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $n = input('name'); $em = input('email'); $m = input('message');
    if ($n === '' || !filter_var($em, FILTER_VALIDATE_EMAIL) || $m === '' || mb_strlen($n) > 100 || mb_strlen($m) > 1000) {
        back('index.php#contact', 'Please enter a valid name, email and message.', 'danger');
    }
    q('INSERT INTO contact_messages (name,email,message) VALUES (?,?,?)', [$n, $em, $m]);
    back('index.php#contact', 'Thank you! Your message has been sent.');
}
$halls = rows('SELECT * FROM banquet_halls WHERE is_active=1 ORDER BY id LIMIT 3');
$menus = rows('SELECT * FROM catering_menus WHERE is_active=1 ORDER BY id LIMIT 4');
$title = 'Home';
include 'includes/header.php';
?>
<header class="hero"><div class="container">
 <p class="text-uppercase mb-2" style="color:var(--gold);letter-spacing:.2em">Weddings · Receptions · Celebrations</p>
 <h1>Celebrate in halls<br>made for memories</h1>
 <p class="lead col-lg-6">Book a banquet hall, choose your menu, taste before you decide and track every rupee in one place.</p>
 <a class="btn btn-gold btn-lg me-2" href="<?= url('halls.php') ?>">Find a Hall</a>
 <a class="btn btn-outline-light btn-lg" href="<?= url('register.php') ?>">Create Account</a>
</div></header>

<section id="about"><div class="container row g-4 align-items-center mx-auto">
 <div class="col-md-6"><h2>About us</h2><p>Utsav Banquets brings elegant venues and trusted caterers together. From a 100-guest birthday to a 1000-guest wedding, you get transparent quotations and a guaranteed date and shift.</p></div>
 <div class="col-md-6"><img class="img-fluid rounded-4" src="<?= url('assets/images/hall2.jpg') ?>" alt="Banquet hall illustration"></div>
</div></section>

<section class="bg-white"><div class="container"><h2 class="mb-4">Featured halls</h2><div class="row g-4">
<?php foreach ($halls as $h): ?>
 <div class="col-md-4"><div class="card h-100"><img class="card-img-top" src="<?= img($h['image']) ?>" alt="">
  <div class="card-body"><h3 class="h5"><?= e($h['name']) ?></h3><p class="text-muted mb-2"><i class="bi bi-geo-alt"></i> <?= e($h['location']) ?> · <?= (int)$h['capacity'] ?> guests</p>
  <p class="fw-bold"><?= money($h['rent']) ?> <small class="text-muted">per shift</small></p><a class="btn btn-primary" href="<?= url('hall.php?id=' . $h['id']) ?>">View details</a></div></div></div>
<?php endforeach; ?>
</div></div></section>

<section><div class="container"><h2>Catering services</h2>
 <div class="row g-4 my-1">
 <?php foreach ([['egg-fried', 'Multi-cuisine buffet', 'North Indian, South Indian, Chinese and Continental.'], ['cup-straw', 'Live counters', 'Chaat, dosa, dessert and mocktail counters.'], ['people', 'Trained staff', 'Uniformed servers, setup and clean-up.']] as [$i, $t, $d]): ?>
  <div class="col-md-4"><div class="card h-100 p-4"><i class="bi bi-<?= $i ?> fs-2" style="color:var(--gold)"></i><h3 class="h5"><?= $t ?></h3><p class="mb-0"><?= $d ?></p></div></div>
 <?php endforeach; ?>
 </div>
 <h2 class="mt-5 mb-4" id="menus">Popular menus</h2><div class="row g-4">
 <?php foreach ($menus as $m): ?>
  <div class="col-sm-6 col-lg-3"><div class="card h-100"><img class="card-img-top" src="<?= img($m['image']) ?>" alt=""><div class="card-body">
   <span class="badge text-bg-<?= $m['menu_type'] === 'veg' ? 'success' : 'danger' ?>"><?= $m['menu_type'] === 'veg' ? 'Veg' : 'Non-Veg' ?></span>
   <h3 class="h6 mt-2"><?= e($m['name']) ?></h3><b><?= money($m['price_per_plate']) ?></b> / plate</div></div></div>
 <?php endforeach; ?>
 </div></div></section>

<section class="bg-white"><div class="container"><h2 class="mb-4">Why choose us</h2><div class="row g-4">
<?php foreach ([['shield-check', 'No double booking', 'Each date and shift is reserved for one event only.'], ['receipt', 'Clear quotations', 'Full price breakdown before you approve.'], ['cup-hot', 'Taste first', 'Schedule a tasting session with the caterer.'], ['wallet2', 'Track payments', 'See advances paid and balance due.']] as [$i, $t, $d]): ?>
 <div class="col-sm-6 col-lg-3"><i class="bi bi-<?= $i ?> fs-2" style="color:var(--gold)"></i><h3 class="h5"><?= $t ?></h3><p><?= $d ?></p></div>
<?php endforeach; ?>
</div></div></section>

<section id="contact"><div class="container row g-4 mx-auto">
 <div class="col-md-5"><h2>Contact us</h2><p>12 Celebration Road, Jaipur<br>+91 98765 43210<br>hello@example.com</p></div>
 <div class="col-md-7"><form method="post" class="card p-4"><?= csrf() ?>
  <div class="row g-3"><div class="col-sm-6"><input class="form-control" name="name" placeholder="Your name" required maxlength="100"></div>
  <div class="col-sm-6"><input class="form-control" type="email" name="email" placeholder="Email" required></div>
  <div class="col-12"><textarea class="form-control" name="message" rows="3" placeholder="Message" required maxlength="1000"></textarea></div>
  <div class="col-12"><button class="btn btn-primary">Send message</button></div></div></form></div>
</div></section>
<?php include 'includes/footer.php'; ?>
