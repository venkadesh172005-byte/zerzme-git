<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$repoId = (int)($_GET['repo_id'] ?? $_POST['repo_id'] ?? 0);
$repo = one('SELECT * FROM repositories WHERE id=?', [$repoId]);
if (!$repo) { http_response_code(404); exit('Repository not found'); }
require_repo_access($repoId, 'Developer');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    query('INSERT INTO merge_requests (repository_id, source_branch_id, target_branch_id, title, description, author_id, status) VALUES (?, ?, ?, ?, ?, ?, "open")', [$repoId, (int)$_POST['source_branch_id'], (int)$_POST['target_branch_id'], trim($_POST['title']), trim($_POST['description']), $user['id']]);
    add_activity($repoId, (int)$user['id'], 'merge_request', 'Opened merge request ' . trim($_POST['title']));
    flash('success', 'Merge request created.');
    header('Location: merge-requests.php?repo_id=' . $repoId); exit;
}
$branches = all_rows('SELECT * FROM branches WHERE repository_id=? ORDER BY name', [$repoId]);
layout_header('Create Merge Request', $user); repo_nav($repoId, 'Merge Requests');
?>
<section class="form-panel">
  <h1>Create merge request</h1>
  <form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="repo_id" value="<?= $repoId ?>">
    <label>Title<input name="title" required></label><label>Description<textarea name="description"></textarea></label>
    <label>Source branch<select name="source_branch_id"><?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option><?php endforeach; ?></select></label>
    <label>Target branch<select name="target_branch_id"><?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= $b['name']==='main'?'selected':'' ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></label>
    <button class="btn primary">Create request</button>
  </form>
</section>
<?php layout_footer(); ?>

