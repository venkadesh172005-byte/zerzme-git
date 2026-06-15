<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$repoId = (int)($_GET['repo_id'] ?? 0);
$where = $repoId ? 'WHERE i.repository_id=?' : ($user['role']==='Admin' ? '' : 'WHERE (i.assigned_to=? OR rm.user_id=?)');
$params = $repoId ? [$repoId] : ($user['role']==='Admin' ? [] : [$user['id'], $user['id']]);
$sql = 'SELECT i.*, r.name repo_name, u.name assignee_name FROM issues i JOIN repositories r ON r.id=i.repository_id LEFT JOIN users u ON u.id=i.assigned_to LEFT JOIN repository_members rm ON rm.repository_id=r.id ' . $where . ' GROUP BY i.id ORDER BY i.updated_at DESC';
$issues = all_rows($sql, $params);
layout_header('Issues', $user);
if ($repoId) repo_nav($repoId, 'Issues');
?>
<div class="page-head"><h1>Issues</h1><?php if ($repoId && can_repo($repoId, 'Developer')): ?><a class="btn primary" href="create-issue.php?repo_id=<?= $repoId ?>">New issue</a><?php endif; ?></div>
<section class="panel"><?php foreach ($issues as $i): ?><a class="issue-row" href="issue-details.php?id=<?= (int)$i['id'] ?>"><span class="status <?= e($i['status']) ?>"><?= e($i['status']) ?></span><strong><?= e($i['title']) ?></strong><small><?= e($i['repo_name']) ?> · <?= e($i['priority']) ?> · <?= e($i['assignee_name'] ?? 'Unassigned') ?></small></a><?php endforeach; ?></section>
<?php layout_footer(); ?>

