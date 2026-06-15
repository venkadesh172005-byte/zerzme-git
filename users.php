<?php
require_once __DIR__ . '/auth.php';
$user = require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    query('UPDATE users SET role=?, status=?, updated_at=NOW() WHERE id=?', [$_POST['role'], $_POST['status'], (int)$_POST['user_id']]);
    flash('success', 'User updated.');
    header('Location: users.php'); exit;
}
$users = all_rows('SELECT * FROM users ORDER BY created_at DESC');
layout_header('Users', $user);
?>
<h1>User administration</h1><section class="panel table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($users as $u): ?><tr><form method="post"><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><select name="role"><?php foreach (['Admin','Manager','Developer','Viewer'] as $r): ?><option <?= $u['role']===$r?'selected':'' ?>><?= e($r) ?></option><?php endforeach; ?></select></td><td><select name="status"><option <?= $u['status']==='active'?'selected':'' ?>>active</option><option <?= $u['status']==='disabled'?'selected':'' ?>>disabled</option></select></td><td><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><button class="btn">Save</button></td></form></tr><?php endforeach; ?></tbody></table></section>
<?php layout_footer(); ?>

