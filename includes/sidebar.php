<?php
$navLinks = [
 'admin' => ['index' => ['speedometer2', 'Dashboard'], 'halls' => ['building', 'Banquet Halls'], 'users' => ['people', 'Users'],
    'bookings' => ['calendar-check', 'Bookings'], 'quotations' => ['receipt', 'Quotations'], 'availability' => ['lock', 'Availability Lock'],
    'payments' => ['cash-stack', 'Advance Payments'], 'messages' => ['envelope', 'Messages']],
 'caterer' => ['index' => ['speedometer2', 'Dashboard'], 'menus' => ['journal-richtext', 'Menus'], 'kitchen' => ['fire', 'Kitchen Prep'],
    'checklist' => ['check2-square', 'Event Checklist'], 'tastings' => ['cup-hot', 'Tasting Sessions']],
 'client' => ['index' => ['speedometer2', 'Dashboard'], '../halls' => ['search', 'Search Halls'], 'book' => ['calendar-plus', 'Book Event'],
    'bookings' => ['calendar-check', 'My Bookings'], 'tastings' => ['cup-hot', 'Tasting Sessions'], 'payments' => ['cash-stack', 'Payment History']],
];
$current = basename($_SERVER['SCRIPT_NAME'], '.php');
?>
<aside class="offcanvas-lg offcanvas-start sidebar" id="side" tabindex="-1">
 <a class="brand" href="<?= url('index.php') ?>">&#10022; Utsav Banquets</a>
 <nav>
  <?php foreach ($navLinks[$u['role']] as $file => [$icon, $label]): ?>
   <a class="<?= $current === $file ? 'active' : '' ?>" href="<?= url($u['role'] . "/$file.php") ?>"><i class="bi bi-<?= $icon ?>"></i> <?= $label ?></a>
  <?php endforeach; ?>
 </nav>
 <form method="post" action="<?= url('logout.php') ?>" class="p-3"><?= csrf() ?><button class="btn btn-outline-light w-100">Logout</button></form>
</aside>
