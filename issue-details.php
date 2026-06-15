<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$issue = one('SELECT i.*, r.name repo_name, l.name label_name, l.color label_color, a.name assignee_name, c.name creator_name FROM issues i JOIN repositories r ON r.id=i.repository_id LEFT JOIN labels l ON l.id=i.label_id LEFT JOIN users a ON a.id=i.assigned_to LEFT JOIN users c ON c.id=i.created_by WHERE i.id=?', [(int)($_GET['id'] ?? $_POST['id'] ?? 0)]);
if (!$issue) { http_response_code(404); exit('Issue not found'); }
require_repo_access((int)$issue['repository_id'], 'Viewer');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf(); require_repo_access((int)$issue['repository_id'], 'Developer');
    if (($_POST['action'] ?? '') === 'comment') {
        query('INSERT INTO issue_comments (issue_id, user_id, comment) VALUES (?, ?, ?)', [$issue['id'], $user['id'], trim($_POST['comment'])]);
        add_activity((int)$issue['repository_id'], (int)$user['id'], 'issue_comment', 'Commented on issue ' . $issue['title']);
    } elseif (($_POST['action'] ?? '') === 'update') {
        query('UPDATE issues SET status=?, board_column=?, priority=?, updated_at=NOW() WHERE id=?', [$_POST['status'], $_POST['board_column'], $_POST['priority'], $issue['id']]);
        add_activity((int)$issue['repository_id'], (int)$user['id'], 'issue', 'Updated issue ' . $issue['title']);
    }
    header('Location: issue-details.php?id=' . (int)$issue['id']); exit;
}
$comments = all_rows('SELECT c.*, u.name user_name FROM issue_comments c JOIN users u ON u.id=c.user_id WHERE c.issue_id=? ORDER BY c.created_at', [$issue['id']]);
layout_header($issue['title'], $user); repo_nav((int)$issue['repository_id'], 'Issues');
?>
<section class="panel"><h1><?= e($issue['title']) ?></h1><p><?= nl2br(e($issue['description'])) ?></p><p><span class="status <?= e($issue['status']) ?>"><?= e($issue['status']) ?></span> <?= e($issue['priority']) ?> · <?= e($issue['label_name'] ?? 'No label') ?> · assigned to <?= e($issue['assignee_name'] ?? 'Unassigned') ?></p></section>
<?php if (can_repo((int)$issue['repository_id'], 'Developer')): ?><section class="form-panel"><h2>Update</h2><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$issue['id'] ?>"><input type="hidden" name="action" value="update"><label>Status<select name="status"><?php foreach (['open','in progress','closed'] as $s): ?><option <?= $issue['status']===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?></select></label><label>Board<select name="board_column"><?php foreach (['Todo','In Progress','Review','Done'] as $s): ?><option <?= $issue['board_column']===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?></select></label><label>Priority<select name="priority"><?php foreach (['Low','Medium','High','Critical'] as $p): ?><option <?= $issue['priority']===$p?'selected':'' ?>><?= e($p) ?></option><?php endforeach; ?></select></label><button class="btn primary">Update issue</button></form></section><?php endif; ?>
<section class="panel"><h2>Comments</h2><?php foreach ($comments as $c): ?><div class="comment"><strong><?= e($c['user_name']) ?></strong><small><?= e($c['created_at']) ?></small><p><?= nl2br(e($c['comment'])) ?></p></div><?php endforeach; ?><?php if (can_repo((int)$issue['repository_id'], 'Developer')): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$issue['id'] ?>"><input type="hidden" name="action" value="comment"><textarea name="comment" required placeholder="Leave a comment"></textarea><button class="btn">Comment</button></form><?php endif; ?></section>
<?php layout_footer(); ?>

