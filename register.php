<?php
require_once __DIR__ . '/auth.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        $error = 'Enter a valid name, email, and password of at least 6 characters.';
    } elseif (one('SELECT id FROM users WHERE email = ?', [$email])) {
        $error = 'That email is already registered.';
    } else {
        query('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, "Developer")', [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        flash('success', 'Account created. You can sign in now.');
        header('Location: login.php');
        exit;
    }
}
layout_header('Register');
?>
<section class="auth-card">
  <h1>Create employee account</h1>
  <?php if ($error): ?><div class="flash danger"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <label>Name<input name="name" required></label>
    <label>Email<input type="email" name="email" required></label>
    <label>Password<input type="password" name="password" minlength="6" required></label>
    <button class="btn primary">Register</button>
  </form>
</section>
<?php layout_footer(); ?>

