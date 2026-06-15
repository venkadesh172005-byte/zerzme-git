<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$repoId = (int)($_GET['id'] ?? 0);
$repo = one('SELECT r.*, u.name owner_name FROM repositories r JOIN users u ON u.id=r.owner_id WHERE r.id=?', [$repoId]);
if (!$repo) { http_response_code(404); exit('Repository not found'); }
require_repo_access($repoId, 'Viewer');
$branchId = (int)($_GET['branch_id'] ?? ensure_main_branch($repoId));
$branch = one('SELECT * FROM branches WHERE id=? AND repository_id=?', [$branchId, $repoId]) ?: one('SELECT * FROM branches WHERE repository_id=? AND name="main"', [$repoId]);
$branchId = (int)$branch['id'];
$files = all_rows('SELECT * FROM files WHERE repository_id=? AND branch_id=? ORDER BY file_path', [$repoId, $branchId]);
$commits = all_rows('SELECT c.*, u.name author_name FROM commits c JOIN users u ON u.id=c.author_id WHERE c.repository_id=? AND c.branch_id=? ORDER BY c.created_at DESC LIMIT 5', [$repoId, $branchId]);
$issues = all_rows('SELECT * FROM issues WHERE repository_id=? ORDER BY updated_at DESC LIMIT 5', [$repoId]);
$mrs = all_rows('SELECT * FROM merge_requests WHERE repository_id=? ORDER BY updated_at DESC LIMIT 5', [$repoId]);
layout_header($repo['name'], $user);
?>
<div class="repo-title"><div><h1><?= e($repo['name']) ?></h1><p><?= e($repo['description']) ?></p><small><?= e($repo['visibility']) ?> · owner <?= e($repo['owner_name']) ?></small></div><a class="btn" href="upload-file.php?repo_id=<?= $repoId ?>&branch_id=<?= $branchId ?>">Upload</a></div>
<?php repo_nav($repoId, 'Code'); ?>
<form class="branch-picker" method="get"><input type="hidden" name="id" value="<?= $repoId ?>"><label>Branch <select name="branch_id" onchange="this.form.submit()"><?php foreach (all_rows('SELECT * FROM branches WHERE repository_id=? ORDER BY name', [$repoId]) as $b): ?><option value="<?= (int)$b['id'] ?>" <?= (int)$b['id']===$branchId?'selected':'' ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></label></form>
<div class="grid two">
  <section class="panel">
    <h2>Files</h2>
    <?php foreach ($files as $f): ?><div class="file-row"><a href="file-view.php?id=<?= (int)$f['id'] ?>">📄 <?= e($f['file_path']) ?></a><span><?= number_format((int)$f['size']) ?> bytes</span></div><?php endforeach; ?>
    <?php if (!$files): ?><p class="muted">No files yet. Upload a folder or file to start history.</p><?php endif; ?>
  </section>
  <section class="panel">
    <h2>Latest commits</h2><?php foreach ($commits as $c): ?><a class="row" href="commit-details.php?id=<?= (int)$c['id'] ?>"><?= e($c['message']) ?><small><?= e($c['author_name']) ?> · <?= e($c['created_at']) ?></small></a><?php endforeach; ?>
    <h2>Issues</h2><?php foreach ($issues as $i): ?><a class="row" href="issue-details.php?id=<?= (int)$i['id'] ?>"><span class="status <?= e($i['status']) ?>"><?= e($i['status']) ?></span><?= e($i['title']) ?></a><?php endforeach; ?>
    <h2>Merge requests</h2><?php foreach ($mrs as $m): ?><a class="row" href="merge-requests.php?repo_id=<?= $repoId ?>">!<?= (int)$m['id'] ?> <?= e($m['title']) ?> <span class="status"><?= e($m['status']) ?></span></a><?php endforeach; ?>
  </section>
</div>
<?php layout_footer(); ?>

