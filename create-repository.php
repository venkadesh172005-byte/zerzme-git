<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = preg_replace('/[^A-Za-z0-9._-]/', '-', trim($_POST['name'] ?? ''));
    $description = trim($_POST['description'] ?? '');
    $visibility = in_array($_POST['visibility'] ?? 'private', ['private','internal'], true) ? $_POST['visibility'] : 'private';
    if ($name === '') {
        $error = 'Repository name is required.';
    } else {
        query('INSERT INTO repositories (name, description, owner_id, visibility) VALUES (?, ?, ?, ?)', [$name, $description, $user['id'], $visibility]);
        $repoId = (int)db()->lastInsertId();
        query('INSERT INTO repository_members (repository_id, user_id, role, added_by) VALUES (?, ?, "Manager", ?)', [$repoId, $user['id'], $user['id']]);
        ensure_main_branch($repoId);
        add_activity($repoId, (int)$user['id'], 'repository', 'Created repository ' . $name);
        flash('success', 'Repository created.');
        header('Location: repository.php?id=' . $repoId);
        exit;
    }
}
layout_header('Create Repository', $user);
?>
<section class="form-panel">
  <h1>Create repository</h1>
  <?php if ($error): ?><div class="flash danger"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <label>Name<input name="name" required placeholder="office-portal"></label>
    <label>Description<textarea name="description" rows="3"></textarea></label>
    <label>Visibility<select name="visibility"><option value="private">Private</option><option value="internal">Internal</option></select></label>
    <button class="btn primary">Create</button>
  </form>
</section>
<?php layout_footer(); ?>

