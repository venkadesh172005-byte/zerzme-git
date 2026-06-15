<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$repoId = (int)($_GET['repo_id'] ?? $_POST['repo_id'] ?? 0);
$repo = one('SELECT * FROM repositories WHERE id=?', [$repoId]);
if (!$repo) { http_response_code(404); exit('Repository not found'); }
require_repo_access($repoId, 'Viewer');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf(); require_repo_access($repoId, 'Manager');
    $mr = one('SELECT * FROM merge_requests WHERE id=? AND repository_id=?', [(int)$_POST['mr_id'], $repoId]);
    if ($mr) {
        $action = $_POST['action'] ?? '';
        if ($action === 'approve' || $action === 'reject') {
            query('UPDATE merge_requests SET status=?, reviewer_id=?, reviewed_at=NOW(), updated_at=NOW() WHERE id=?', [$action === 'approve' ? 'approved' : 'rejected', $user['id'], $mr['id']]);
            add_activity($repoId, (int)$user['id'], 'merge_request', ucfirst($action) . ' merge request ' . $mr['title']);
        }
        if ($action === 'merge' && $mr['status'] === 'approved') {
            $main = ensure_main_branch($repoId);
            foreach (all_rows('SELECT * FROM files WHERE repository_id=? AND branch_id=?', [$repoId, $mr['source_branch_id']]) as $f) {
                $target = safe_repo_path($repoId, $main, $f['file_path']);
                if (!is_dir(dirname($target))) mkdir(dirname($target), 0755, true);
                if (is_file($f['storage_path'])) copy($f['storage_path'], $target);
                $existing = one('SELECT id FROM files WHERE repository_id=? AND branch_id=? AND file_path=?', [$repoId, $main, $f['file_path']]);
                if ($existing) query('UPDATE files SET size=?, mime_type=?, storage_path=?, checksum=?, updated_by=?, updated_at=NOW() WHERE id=?', [$f['size'],$f['mime_type'],$target,$f['checksum'],$user['id'],$existing['id']]);
                else query('INSERT INTO files (repository_id, branch_id, file_path, file_name, mime_type, size, storage_path, checksum, created_by, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$repoId,$main,$f['file_path'],$f['file_name'],$f['mime_type'],$f['size'],$target,$f['checksum'],$user['id'],$user['id']]);
            }
            query('UPDATE merge_requests SET status="merged", merged_at=NOW(), updated_at=NOW() WHERE id=?', [$mr['id']]);
            create_commit($repoId, $main, (int)$user['id'], 'Merge request: ' . $mr['title'], [['file_path'=>'branch merge','change_type'=>'merged']]);
        }
        flash('success', 'Merge request updated.');
    }
    header('Location: merge-requests.php?repo_id=' . $repoId); exit;
}
$mrs = all_rows('SELECT mr.*, sb.name source_name, tb.name target_name, u.name author_name FROM merge_requests mr JOIN branches sb ON sb.id=mr.source_branch_id JOIN branches tb ON tb.id=mr.target_branch_id JOIN users u ON u.id=mr.author_id WHERE mr.repository_id=? ORDER BY mr.updated_at DESC', [$repoId]);
layout_header('Merge Requests', $user); repo_nav($repoId, 'Merge Requests');
?>
<div class="page-head"><h1>Merge requests</h1><?php if (can_repo($repoId, 'Developer')): ?><a class="btn primary" href="create-merge-request.php?repo_id=<?= $repoId ?>">New merge request</a><?php endif; ?></div>
<section class="panel"><?php foreach ($mrs as $m): ?><div class="merge-card"><h2><?= e($m['title']) ?> <span class="status"><?= e($m['status']) ?></span></h2><p><?= e($m['source_name']) ?> → <?= e($m['target_name']) ?> by <?= e($m['author_name']) ?></p><p><?= e($m['description']) ?></p><?php if (can_repo($repoId, 'Manager') && !in_array($m['status'], ['merged','rejected'], true)): ?><form method="post" class="actions"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="repo_id" value="<?= $repoId ?>"><input type="hidden" name="mr_id" value="<?= (int)$m['id'] ?>"><button class="btn" name="action" value="approve">Approve</button><button class="btn danger" name="action" value="reject">Reject</button><?php if ($m['status']==='approved'): ?><button class="btn primary" name="action" value="merge">Merge into main</button><?php endif; ?></form><?php endif; ?></div><?php endforeach; ?></section>
<?php layout_footer(); ?>

