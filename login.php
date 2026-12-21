<?php
require 'includes/auth.php';
if (user()) redirect(user()['role'] . '/index.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = row('SELECT * FROM users WHERE email=?', [strtolower(input('email'))]);
    if (!$u || !password_verify($_POST['password'] ?? '', $u['password'])) back('login.php', 'Invalid email or password.', 'danger');
    if (!$u['is_active']) back('login.php', 'Your account is inactive. Please contact the administrator.', 'warning');
    session_regenerate_id(true);
    $_SESSION['uid'] = $u['id'];
    back($u['role'] . '/index.php', 'Welcome, ' . $u['name'] . '!');
}
$title = 'Login';
include 'includes/header.php';
?>
<div class="container py-5" style="max-width:440px"><form method="post" class="card p-4"><?= csrf() ?>
 <h1 class="h3 mb-3">Login</h1>
 <label class="form-label">Email</label><input class="form-control mb-3" type="email" name="email" required autofocus>
 <label class="form-label">Password</label><input class="form-control mb-3" type="password" name="password" required>
 <button class="btn btn-primary w-100">Login</button>
 <p class="mt-3 mb-0 small">New here? <a href="<?= url('register.php') ?>">Register</a></p>
</form></div>
<?php include 'includes/footer.php'; ?>
