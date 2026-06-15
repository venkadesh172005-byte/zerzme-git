<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$repoId = (int)($_GET['repo_id'] ?? $_POST['repo_id'] ?? 0);
$repo = one('SELECT * FROM repositories WHERE id=?', [$repoId]);
if (!$repo) { http_response_code(404); exit('Repository not found'); }
require_repo_access($repoId, 'Viewer');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf(); require_repo_access($repoId, 'Manager');
    query('INSERT INTO repository_members (repository_id, user_id, role, added_by) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE role=VALUES(role)', [$repoId, (int)$_POST['user_id'], $_POST['role'], $user['id']]);
    notify_user((int)$_POST['user_id'], 'Repository access updated', 'You were added to ' . $repo['name'], 'repository.php?id=' . $repoId);
    flash('success', 'Team member saved.');
    header('Location: team.php?repo_id=' . $repoId); exit;
}
$members = all_rows('SELECT m.*, u.name, u.email FROM repository_members m JOIN users u ON u.id=m.user_id WHERE m.repository_id=? ORDER BY u.name', [$repoId]);
$users = all_rows('SELECT id,name,email FROM users WHERE status="active" ORDER BY name');
layout_header('Team', $user); repo_nav($repoId, 'Team');
?>
<h1>Team</h1><section class="panel"><?php foreach ($members as $m): ?><div class="file-row"><span><?= e($m['name']) ?> <small><?= e($m['email']) ?></small></span><span class="status"><?= e($m['role']) ?></span></div><?php endforeach; ?></section>
<?php if (can_repo($repoId, 'Manager')): ?><section class="form-panel"><h2>Add or update member</h2><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="repo_id" value="<?= $repoId ?>"><label>User<select name="user_id"><?php foreach ($users as $u): ?><option value="<?= (int)$u['id'] ?>"><?= e($u['name'].' - '.$u['email']) ?></option><?php endforeach; ?></select></label><label>Role<select name="role"><option>Viewer</option><option>Developer</option><option>Manager</option></select></label><button class="btn primary">Save member</button></form></section><?php endif; ?>
<?php layout_footer(); ?>

