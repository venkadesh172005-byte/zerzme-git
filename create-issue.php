<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$repoId = (int)($_GET['repo_id'] ?? $_POST['repo_id'] ?? 0);
$repo = one('SELECT * FROM repositories WHERE id=?', [$repoId]);
if (!$repo) { http_response_code(404); exit('Repository not found'); }
require_repo_access($repoId, 'Developer');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    query('INSERT INTO issues (repository_id, title, description, created_by, assigned_to, label_id, priority, status, board_column) VALUES (?, ?, ?, ?, ?, ?, ?, "open", "Todo")', [$repoId, trim($_POST['title']), trim($_POST['description']), $user['id'], ($_POST['assigned_to'] ?: null), ($_POST['label_id'] ?: null), $_POST['priority']]);
    $issueId = (int)db()->lastInsertId();
    if (!empty($_POST['assigned_to'])) notify_user((int)$_POST['assigned_to'], 'New issue assigned', trim($_POST['title']), 'issue-details.php?id=' . $issueId);
    add_activity($repoId, (int)$user['id'], 'issue', 'Created issue ' . trim($_POST['title']));
    flash('success', 'Issue created.');
    header('Location: issue-details.php?id=' . $issueId); exit;
}
$members = all_rows('SELECT u.* FROM users u JOIN repository_members m ON m.user_id=u.id WHERE m.repository_id=? ORDER BY u.name', [$repoId]);
$labels = all_rows('SELECT * FROM labels WHERE repository_id=? OR repository_id IS NULL ORDER BY name', [$repoId]);
layout_header('Create Issue', $user); repo_nav($repoId, 'Issues');
?>
<section class="form-panel"><h1>Create issue</h1><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="repo_id" value="<?= $repoId ?>"><label>Title<input name="title" required></label><label>Description<textarea name="description"></textarea></label><label>Assign<select name="assigned_to"><option value="">Unassigned</option><?php foreach ($members as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['name']) ?></option><?php endforeach; ?></select></label><label>Label<select name="label_id"><option value="">None</option><?php foreach ($labels as $l): ?><option value="<?= (int)$l['id'] ?>"><?= e($l['name']) ?></option><?php endforeach; ?></select></label><label>Priority<select name="priority"><option>Medium</option><option>Low</option><option>High</option><option>Critical</option></select></label><button class="btn primary">Create issue</button></form></section>
<?php layout_footer(); ?>

