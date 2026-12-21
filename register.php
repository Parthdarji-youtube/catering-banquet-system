<?php
require 'includes/auth.php';
if (user()) redirect(user()['role'] . '/index.php');
$old = ['name' => '', 'email' => '', 'phone' => '', 'role' => 'client'];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $v) $old[$k] = input($k);
    $old['email'] = strtolower($old['email']);
    $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (mb_strlen($old['name']) < 3 || mb_strlen($old['name']) > 100) $errors[] = 'Name must be 3 to 100 characters.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 150) $errors[] = 'Enter a valid email address.';
    if (!preg_match('/^[6-9]\d{9}$/', $old['phone'])) $errors[] = 'Enter a valid 10-digit mobile number.';
    if (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) $errors[] = 'Password needs 8+ characters with letters and numbers.';
    if ($pw !== ($_POST['confirm'] ?? '')) $errors[] = 'Passwords do not match.';
    if (!in_array($old['role'], ['client', 'caterer'], true)) $errors[] = 'Invalid role.';
    if (!$errors && val('SELECT COUNT(*) FROM users WHERE email=?', [$old['email']])) $errors[] = 'This email is already registered.';
    if (!$errors) {
        // Caterer accounts need admin activation
        q('INSERT INTO users (name,email,phone,password,role,is_active) VALUES (?,?,?,?,?,?)',
            [$old['name'], $old['email'], $old['phone'], password_hash($pw, PASSWORD_DEFAULT), $old['role'], $old['role'] === 'client' ? 1 : 0]);
        back('login.php', $old['role'] === 'client' ? 'Registration successful. Please log in.' : 'Registered. An admin must activate your caterer account.');
    }
}
$title = 'Register';
include 'includes/header.php';
?>
<div class="container py-5" style="max-width:520px"><form method="post" class="card p-4"><?= csrf() ?>
 <h1 class="h3 mb-3">Create account</h1>
 <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
 <input class="form-control mb-3" name="name" placeholder="Full name" value="<?= e($old['name']) ?>" required minlength="3" maxlength="100">
 <input class="form-control mb-3" type="email" name="email" placeholder="Email" value="<?= e($old['email']) ?>" required>
 <input class="form-control mb-3" name="phone" placeholder="10-digit mobile" value="<?= e($old['phone']) ?>" required pattern="[6-9][0-9]{9}">
 <select class="form-select mb-3" name="role"><option value="client">I am a Client</option><option value="caterer" <?= $old['role'] === 'caterer' ? 'selected' : '' ?>>I am a Caterer</option></select>
 <input class="form-control mb-3" type="password" name="password" placeholder="Password (8+, letters & numbers)" required minlength="8">
 <input class="form-control mb-3" type="password" name="confirm" placeholder="Confirm password" required minlength="8">
 <button class="btn btn-primary">Register</button>
</form></div>
<?php include 'includes/footer.php'; ?>
