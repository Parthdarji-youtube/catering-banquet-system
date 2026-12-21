<?php if (!empty($dash)): ?></main><?php else: ?>
<footer class="brandbar text-white-50 py-4 mt-5"><div class="container d-flex flex-wrap justify-content-between gap-2">
 <span>&#10022; Utsav Banquets — Catering &amp; Banquet Hall Booking</span><span>College project · <?= date('Y') ?></span>
</div></footer>
<?php endif; ?>
<div class="toast-container position-fixed bottom-0 end-0 p-3">
<?php foreach ($_SESSION['flash'] ?? [] as [$type, $msg]): ?>
 <div class="toast text-bg-<?= $type ?>" role="alert" data-bs-delay="6000"><div class="d-flex"><div class="toast-body"><?= e($msg) ?></div>
 <button class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div></div>
<?php endforeach; unset($_SESSION['flash']); ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body></html>
