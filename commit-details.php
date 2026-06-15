<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$commit = one('SELECT c.*, r.name repo_name, b.name branch_name, u.name author_name FROM commits c JOIN repositories r ON r.id=c.repository_id JOIN branches b ON b.id=c.branch_id JOIN users u ON u.id=c.author_id WHERE c.id=?', [(int)($_GET['id'] ?? 0)]);
if (!$commit) { http_response_code(404); exit('Commit not found'); }
require_repo_access((int)$commit['repository_id'], 'Viewer');
$files = all_rows('SELECT * FROM commit_files WHERE commit_id=? ORDER BY file_path', [$commit['id']]);
layout_header('Commit Details', $user); repo_nav((int)$commit['repository_id'], 'Commits');
?>
<section class="panel">
  <h1><?= e($commit['message']) ?></h1>
  <p><?= e($commit['author_name']) ?> committed to <?= e($commit['branch_name']) ?> on <?= e($commit['created_at']) ?></p>
  <h2>Changed files</h2>
  <?php foreach ($files as $f): ?><div class="file-row"><span><?= e($f['file_path']) ?></span><span class="status"><?= e($f['change_type']) ?></span></div><?php endforeach; ?>
</section>
<?php layout_footer(); ?>

