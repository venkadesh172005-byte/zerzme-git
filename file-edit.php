<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$file = one('SELECT * FROM files WHERE id=?', [(int)($_GET['id'] ?? $_POST['id'] ?? 0)]);
if (!$file) { http_response_code(404); exit('File not found'); }
require_repo_access((int)$file['repository_id'], 'Developer');
if (!is_text_file($file['file_name'])) exit('This file type is not editable in browser.');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $message = trim($_POST['message'] ?? ('Edit ' . $file['file_path']));
    file_put_contents($file['storage_path'], $_POST['content'] ?? '');
    query('UPDATE files SET size=?, checksum=?, updated_by=?, updated_at=NOW() WHERE id=?', [filesize($file['storage_path']), hash_file('sha256', $file['storage_path']), $user['id'], $file['id']]);
    create_commit((int)$file['repository_id'], (int)$file['branch_id'], (int)$user['id'], $message, [['file_id'=>$file['id'], 'file_path'=>$file['file_path'], 'change_type'=>'modified']]);
    flash('success', 'File edited and committed.');
    header('Location: file-view.php?id=' . (int)$file['id']);
    exit;
}
layout_header('Edit ' . $file['file_name'], $user);
repo_nav((int)$file['repository_id'], 'Code');
?>
<section class="form-panel wide">
  <h1>Edit <?= e($file['file_path']) ?></h1>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$file['id'] ?>">
    <label>Commit message<input name="message" required value="Edit <?= e($file['file_path']) ?>"></label>
    <textarea class="editor" name="content"><?= e(is_file($file['storage_path']) ? file_get_contents($file['storage_path']) : '') ?></textarea>
    <button class="btn primary">Save commit</button>
  </form>
</section>
<?php layout_footer(); ?>

