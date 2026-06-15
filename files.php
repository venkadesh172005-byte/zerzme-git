<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$repoId = (int)($_GET['repo_id'] ?? 0);
$repo = one('SELECT * FROM repositories WHERE id=?', [$repoId]);
if (!$repo) { http_response_code(404); exit('Repository not found'); }
require_repo_access($repoId, 'Viewer');
$branchId = (int)($_GET['branch_id'] ?? ensure_main_branch($repoId));
$files = all_rows('SELECT * FROM files WHERE repository_id=? AND branch_id=? ORDER BY file_path', [$repoId, $branchId]);
layout_header('Files', $user);
repo_nav($repoId, 'Code');
?>
<div class="page-head"><h1><?= e($repo['name']) ?> files</h1><a class="btn primary" href="upload-file.php?repo_id=<?= $repoId ?>&branch_id=<?= $branchId ?>">Upload files</a></div>
<section class="panel"><?php foreach ($files as $f): ?><div class="file-row"><a href="file-view.php?id=<?= (int)$f['id'] ?>"><?= e($f['file_path']) ?></a><span><?= e($f['mime_type']) ?></span></div><?php endforeach; ?></section>
<?php layout_footer(); ?>
