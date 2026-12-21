<nav class="navbar navbar-expand-lg navbar-dark brandbar sticky-top">
 <div class="container">
  <a class="navbar-brand" href="<?= url('index.php') ?>">&#10022; Utsav Banquets</a>
  <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
  <div class="collapse navbar-collapse" id="nav">
   <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
    <li class="nav-item"><a class="nav-link" href="<?= url('index.php#about') ?>">About</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= url('halls.php') ?>">Halls</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= url('index.php#menus') ?>">Menus</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= url('index.php#contact') ?>">Contact</a></li>
    <?php if ($u): ?>
     <li class="nav-item"><a class="btn btn-gold btn-sm" href="<?= url($u['role'] . '/index.php') ?>">Dashboard</a></li>
    <?php else: ?>
     <li class="nav-item"><a class="btn btn-outline-light btn-sm" href="<?= url('login.php') ?>">Login</a></li>
     <li class="nav-item"><a class="btn btn-gold btn-sm" href="<?= url('register.php') ?>">Register</a></li>
    <?php endif; ?>
   </ul>
  </div>
 </div>
</nav>
