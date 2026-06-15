<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$repoId = (int)($_GET['repo_id'] ?? 0);
$repo = one('SELECT * FROM repositories WHERE id=?', [$repoId]);
if (!$repo) { http_response_code(404); exit('Repository not found'); }
require_repo_access($repoId, 'Viewer');
$commits = all_rows('SELECT c.*, b.name branch_name, u.name author_name FROM commits c JOIN branches b ON b.id=c.branch_id JOIN users u ON u.id=c.author_id WHERE c.repository_id=? ORDER BY c.created_at DESC', [$repoId]);
layout_header('Commits', $user); repo_nav($repoId, 'Commits');
?>
<h1>Commit history</h1>
<section class="panel"><?php foreach ($commits as $c): ?><a class="commit" href="commit-details.php?id=<?= (int)$c['id'] ?>"><strong><?= e($c['message']) ?></strong><span><?= e($c['author_name']) ?> committed to <?= e($c['branch_name']) ?> on <?= e($c['created_at']) ?></span></a><?php endforeach; ?></section>
<?php layout_footer(); ?>

