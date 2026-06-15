<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$repoId = (int)($_GET['repo_id'] ?? $_POST['repo_id'] ?? 0);
$repo = one('SELECT * FROM repositories WHERE id=?', [$repoId]);
if (!$repo) { http_response_code(404); exit('Repository not found'); }
require_repo_access($repoId, 'Viewer');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf(); require_repo_access($repoId, 'Developer');
    $name = preg_replace('/[^A-Za-z0-9._-]/', '-', trim($_POST['name'] ?? ''));
    $source = (int)($_POST['source_branch_id'] ?? ensure_main_branch($repoId));
    if ($name === '' || one('SELECT id FROM branches WHERE repository_id=? AND name=?', [$repoId, $name])) {
        $error = 'Use a unique branch name.';
    } else {
        query('INSERT INTO branches (repository_id, name, source_branch_id, created_by) VALUES (?, ?, ?, ?)', [$repoId, $name, $source, $user['id']]);
        $newBranch = (int)db()->lastInsertId();
        foreach (all_rows('SELECT * FROM files WHERE repository_id=? AND branch_id=?', [$repoId, $source]) as $f) {
            $newPath = safe_repo_path($repoId, $newBranch, $f['file_path']);
            if (!is_dir(dirname($newPath))) mkdir(dirname($newPath), 0755, true);
            if (is_file($f['storage_path'])) copy($f['storage_path'], $newPath);
            query('INSERT INTO files (repository_id, branch_id, file_path, file_name, mime_type, size, storage_path, checksum, created_by, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$repoId, $newBranch, $f['file_path'], $f['file_name'], $f['mime_type'], $f['size'], $newPath, $f['checksum'], $user['id'], $user['id']]);
        }
        add_activity($repoId, (int)$user['id'], 'branch', 'Created branch ' . $name);
        flash('success', 'Branch created.');
        header('Location: branches.php?repo_id=' . $repoId); exit;
    }
}
$branches = all_rows('SELECT b.*, u.name creator_name, (SELECT COUNT(*) FROM commits c WHERE c.branch_id=b.id) commit_count FROM branches b LEFT JOIN users u ON u.id=b.created_by WHERE b.repository_id=? ORDER BY b.name', [$repoId]);
layout_header('Branches', $user); repo_nav($repoId, 'Branches');
?>
<div class="page-head"><h1>Branches</h1></div>
<?php if ($error): ?><div class="flash danger"><?= e($error) ?></div><?php endif; ?>
<section class="panel">
<?php foreach ($branches as $b): ?><div class="branch-row"><div><strong><?= e($b['name']) ?></strong><small><?= (int)$b['commit_count'] ?> commits · created by <?= e($b['creator_name'] ?? 'System') ?></small></div><a class="btn" href="repository.php?id=<?= $repoId ?>&branch_id=<?= (int)$b['id'] ?>">Switch</a></div><?php endforeach; ?>
</section>
<?php if (can_repo($repoId, 'Developer')): ?><section class="form-panel"><h2>Create branch</h2><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="repo_id" value="<?= $repoId ?>"><label>Name<input name="name" required placeholder="feature/payroll"></label><label>Source<select name="source_branch_id"><?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option><?php endforeach; ?></select></label><button class="btn primary">Create branch</button></form></section><?php endif; ?>
<?php layout_footer(); ?>

