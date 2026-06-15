<?php
require_once __DIR__ . '/auth.php';
if (current_user()) { header('Location: dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (login_user(trim($_POST['email'] ?? ''), $_POST['password'] ?? '')) {
        header('Location: dashboard.php');
        exit;
    }
    $error = 'Invalid email or password.';
}
layout_header('Login');
?>
<section class="auth-card">
  <h1>Sign in to Zera-git</h1>
  <?php if ($error): ?><div class="flash danger"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <label>Email<input type="email" name="email" required value="admin@officegit.com"></label>
    <label>Password<input type="password" name="password" required value="admin123"></label>
    <button class="btn primary">Login</button>
  </form>
  <p>No employee account yet? <a href="register.php">Register</a></p>
</section>
<?php layout_footer(); ?>
