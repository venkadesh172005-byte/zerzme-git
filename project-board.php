<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$repoId = (int)($_GET['repo_id'] ?? 0);
$repo = one('SELECT * FROM repositories WHERE id=?', [$repoId]);
if (!$repo) { http_response_code(404); exit('Repository not found'); }
require_repo_access($repoId, 'Viewer');
$issues = all_rows('SELECT * FROM issues WHERE repository_id=? ORDER BY priority DESC, updated_at DESC', [$repoId]);
$cols = ['Todo'=>[], 'In Progress'=>[], 'Review'=>[], 'Done'=>[]];
foreach ($issues as $i) { $cols[$i['board_column'] ?: 'Todo'][] = $i; }
layout_header('Project Board', $user); repo_nav($repoId, 'Board');
?>
<h1>Project board</h1><div class="board"><?php foreach ($cols as $name => $items): ?><section class="board-col"><h2><?= e($name) ?></h2><?php foreach ($items as $i): ?><a class="board-card" href="issue-details.php?id=<?= (int)$i['id'] ?>"><strong><?= e($i['title']) ?></strong><span><?= e($i['priority']) ?> · <?= e($i['status']) ?></span></a><?php endforeach; ?></section><?php endforeach; ?></div>
<?php layout_footer(); ?>

