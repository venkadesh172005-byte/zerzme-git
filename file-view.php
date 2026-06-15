<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$file = one('SELECT f.*, r.name repo_name FROM files f JOIN repositories r ON r.id=f.repository_id WHERE f.id=?', [(int)($_GET['id'] ?? 0)]);
if (!$file) { http_response_code(404); exit('File not found'); }
require_repo_access((int)$file['repository_id'], 'Viewer');
if (isset($_GET['download'])) {
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($file['file_name']) . '"');
    readfile($file['storage_path']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verify_csrf();
    require_repo_access((int)$file['repository_id'], 'Manager');
    if (is_file($file['storage_path'])) unlink($file['storage_path']);
    query('DELETE FROM files WHERE id=?', [$file['id']]);
    create_commit((int)$file['repository_id'], (int)$file['branch_id'], (int)$user['id'], 'Delete ' . $file['file_path'], [['file_id'=>null,'file_path'=>$file['file_path'],'change_type'=>'deleted']]);
    flash('success', 'File deleted.');
    header('Location: repository.php?id=' . (int)$file['repository_id'] . '&branch_id=' . (int)$file['branch_id']);
    exit;
}
$content = is_text_file($file['file_name']) && is_file($file['storage_path']) ? file_get_contents($file['storage_path']) : null;
layout_header($file['file_name'], $user);
repo_nav((int)$file['repository_id'], 'Code');
?>
<div class="page-head"><h1><?= e($file['file_path']) ?></h1><div><a class="btn" href="file-view.php?id=<?= (int)$file['id'] ?>&download=1">Download</a><?php if (can_repo((int)$file['repository_id'], 'Developer') && is_text_file($file['file_name'])): ?> <a class="btn" href="file-edit.php?id=<?= (int)$file['id'] ?>">Edit</a><?php endif; ?></div></div>
<section class="panel">
<?php if ($content !== null): ?><pre class="code"><?= e($content) ?></pre><?php else: ?><p>Binary or unsupported preview. Use download to view this file.</p><?php endif; ?>
<?php if (can_repo((int)$file['repository_id'], 'Manager')): ?><form method="post" onsubmit="return confirm('Delete this file?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><button class="btn danger">Delete file</button></form><?php endif; ?>
</section>
<?php layout_footer(); ?>

