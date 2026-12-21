<?php
require '../includes/auth.php';
require_role('admin');
$list = rows('SELECT * FROM contact_messages ORDER BY id DESC');
$dash = true; $title = 'Contact Messages';
include '../includes/header.php';
?>
<div class="card table-responsive"><table class="table mb-0"><thead><tr><th>Name</th><th>Email</th><th>Message</th><th>Received</th></tr></thead><tbody>
<?php foreach ($list as $m): ?><tr><td><?= e($m['name']) ?></td><td><?= e($m['email']) ?></td><td><?= e($m['message']) ?></td><td><?= nice_date($m['created_at']) ?></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="4" class="text-muted">No messages yet.</td></tr><?php endif; ?></tbody></table></div>
<?php include '../includes/footer.php'; ?>
