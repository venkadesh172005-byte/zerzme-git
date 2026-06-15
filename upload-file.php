<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$repoId = (int)($_GET['repo_id'] ?? $_POST['repo_id'] ?? 0);
$repo = one('SELECT * FROM repositories WHERE id=?', [$repoId]);
if (!$repo) { http_response_code(404); exit('Repository not found'); }
require_repo_access($repoId, 'Developer');
$branchId = (int)($_GET['branch_id'] ?? $_POST['branch_id'] ?? ensure_main_branch($repoId));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $message = trim($_POST['message'] ?? 'Upload files');
    $changed = [];
    foreach ($_FILES['files']['name'] ?? [] as $i => $name) {
        if ($_FILES['files']['error'][$i] !== UPLOAD_ERR_OK) continue;
        if ($_FILES['files']['size'][$i] > MAX_UPLOAD_BYTES) { $error = 'One file exceeded the 10MB limit.'; break; }
        $relative = trim($_POST['paths'][$i] ?? $name, '/\\');
        $relative = preg_replace('/[^A-Za-z0-9._\-\/ ]/', '_', str_replace('\\', '/', $relative));
        $target = safe_repo_path($repoId, $branchId, $relative);
        if (!is_dir(dirname($target))) mkdir(dirname($target), 0755, true);
        if (!move_uploaded_file($_FILES['files']['tmp_name'][$i], $target)) continue;
        $mime = mime_content_type($target) ?: 'application/octet-stream';
        $hash = hash_file('sha256', $target);
        $existing = one('SELECT id FROM files WHERE repository_id=? AND branch_id=? AND file_path=?', [$repoId, $branchId, $relative]);
        if ($existing) {
            query('UPDATE files SET size=?, mime_type=?, storage_path=?, checksum=?, updated_by=?, updated_at=NOW() WHERE id=?', [filesize($target), $mime, $target, $hash, $user['id'], $existing['id']]);
            $fileId = (int)$existing['id']; $type = 'modified';
        } else {
            query('INSERT INTO files (repository_id, branch_id, file_path, file_name, mime_type, size, storage_path, checksum, created_by, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$repoId, $branchId, $relative, basename($relative), $mime, filesize($target), $target, $hash, $user['id'], $user['id']]);
            $fileId = (int)db()->lastInsertId(); $type = 'added';
        }
        $changed[] = ['file_id' => $fileId, 'file_path' => $relative, 'change_type' => $type];
    }
    if (!$error && $changed) {
        create_commit($repoId, $branchId, (int)$user['id'], $message, $changed);
        query('UPDATE repositories SET updated_at=NOW() WHERE id=?', [$repoId]);
        flash('success', 'Files uploaded and committed.');
        header('Location: repository.php?id=' . $repoId . '&branch_id=' . $branchId);
        exit;
    } elseif (!$error) {
        $error = 'Choose at least one valid file.';
    }
}
layout_header('Upload Files', $user);
repo_nav($repoId, 'Code');
?>
<section class="form-panel">
  <h1>Upload files to <?= e($repo['name']) ?></h1>
  <?php if ($error): ?><div class="flash danger"><?= e($error) ?></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" id="uploadForm">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="repo_id" value="<?= $repoId ?>"><input type="hidden" name="branch_id" value="<?= $branchId ?>">
    <label>Commit message<input name="message" required value="Upload files"></label>
    <label>Files<input type="file" name="files[]" class="upload-input" multiple></label>
    <label>Folder<input type="file" name="files[]" class="upload-input" multiple webkitdirectory directory></label>
    <div id="pathInputs"></div>
    <button class="btn primary">Upload and commit</button>
  </form>
</section>
<?php layout_footer(); ?>
