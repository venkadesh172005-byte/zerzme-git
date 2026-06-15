<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    if ($name !== '') query('UPDATE users SET name=?, updated_at=NOW() WHERE id=?', [$name, $user['id']]);
    if (!empty($_POST['password'])) query('UPDATE users SET password_hash=?, updated_at=NOW() WHERE id=?', [password_hash($_POST['password'], PASSWORD_DEFAULT), $user['id']]);
    flash('success', 'Settings updated. Sign in again to refresh your session.');
    header('Location: settings.php'); exit;
}
layout_header('Settings', $user);
?>
<section class="form-panel"><h1>Settings</h1><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Name<input name="name" value="<?= e($user['name']) ?>" required></label><label>New password<input type="password" name="password" minlength="6" placeholder="Leave blank to keep current password"></label><button class="btn primary">Save settings</button></form></section>
<?php layout_footer(); ?>

