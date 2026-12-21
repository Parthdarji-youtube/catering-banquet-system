<?php $u = user(); $dash = $dash ?? false; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Home') ?> | Utsav Banquets</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="<?= $dash ? 'dash' : '' ?>">
<?php if ($dash): include __DIR__ . '/sidebar.php'; ?>
<main class="content">
<div class="d-flex justify-content-between align-items-center mb-4 gap-2">
  <button class="btn btn-outline-secondary d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#side" aria-label="Menu">&#9776;</button>
  <h1 class="h3 mb-0 me-auto"><?= e($title) ?></h1>
  <span class="text-muted small d-none d-sm-block"><?= e($u['name']) ?> · <?= e(ucfirst($u['role'])) ?></span>
</div>
<?php else: include __DIR__ . '/navbar.php'; endif; ?>
