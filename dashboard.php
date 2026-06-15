<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$q = trim($_GET['q'] ?? '');
layout_header('Dashboard', $user);
if ($q !== '') {
    $like = '%' . $q . '%';
    $repos = all_rows('SELECT * FROM repositories WHERE name LIKE ? OR description LIKE ? ORDER BY updated_at DESC LIMIT 10', [$like, $like]);
    $files = all_rows('SELECT f.*, r.name repo_name FROM files f JOIN repositories r ON r.id=f.repository_id WHERE f.file_path LIKE ? LIMIT 10', [$like]);
    $issues = all_rows('SELECT i.*, r.name repo_name FROM issues i JOIN repositories r ON r.id=i.repository_id WHERE i.title LIKE ? OR i.description LIKE ? LIMIT 10', [$like, $like]);
    $users = all_rows('SELECT id,name,email,role FROM users WHERE name LIKE ? OR email LIKE ? LIMIT 10', [$like, $like]);
    echo '<h1>Search results for "' . e($q) . '"</h1><div class="grid four">';
    echo '<section class="panel"><h2>Repositories</h2>'; foreach ($repos as $r) echo '<a class="row" href="repository.php?id='.(int)$r['id'].'">'.e($r['name']).'</a>'; echo '</section>';
    echo '<section class="panel"><h2>Files</h2>'; foreach ($files as $f) echo '<a class="row" href="file-view.php?id='.(int)$f['id'].'">'.e($f['repo_name'].'/'.$f['file_path']).'</a>'; echo '</section>';
    echo '<section class="panel"><h2>Issues</h2>'; foreach ($issues as $i) echo '<a class="row" href="issue-details.php?id='.(int)$i['id'].'">'.e($i['repo_name'].' #'.$i['id'].' '.$i['title']).'</a>'; echo '</section>';
    echo '<section class="panel"><h2>Users</h2>'; foreach ($users as $u) echo '<div class="row">'.e($u['name'].' - '.$u['role']).'</div>'; echo '</section></div>';
}
$repos = $user['role'] === 'Admin'
    ? all_rows('SELECT * FROM repositories ORDER BY updated_at DESC LIMIT 8')
    : all_rows('SELECT r.* FROM repositories r JOIN repository_members m ON m.repository_id=r.id WHERE m.user_id=? ORDER BY r.updated_at DESC LIMIT 8', [$user['id']]);
$issues = all_rows('SELECT i.*, r.name repo_name FROM issues i JOIN repositories r ON r.id=i.repository_id WHERE i.assigned_to = ? ORDER BY i.updated_at DESC LIMIT 8', [$user['id']]);
$activities = all_rows('SELECT a.*, u.name user_name, r.name repo_name FROM activities a LEFT JOIN users u ON u.id=a.user_id LEFT JOIN repositories r ON r.id=a.repository_id ORDER BY a.created_at DESC LIMIT 12');
?>
<div class="hero">
  <div><h1><?= $user['role'] === 'Admin' ? 'Admin workspace' : 'Employee workspace' ?></h1><p>Repositories, issues, reviews, and file changes in one office-friendly GitHub-style hub.</p></div>
  <a class="btn primary" href="create-repository.php">New repository</a>
</div>
<div class="grid three">
  <section class="panel"><h2>Assigned repositories</h2><?php foreach ($repos as $r): ?><a class="repo-card" href="repository.php?id=<?= (int)$r['id'] ?>"><strong><?= e($r['name']) ?></strong><span><?= e($r['visibility']) ?> · <?= e($r['description']) ?></span></a><?php endforeach; ?></section>
  <section class="panel"><h2>Assigned issues</h2><?php foreach ($issues as $i): ?><a class="row" href="issue-details.php?id=<?= (int)$i['id'] ?>"><span class="status <?= e($i['status']) ?>"><?= e($i['status']) ?></span><?= e($i['title']) ?></a><?php endforeach; ?></section>
  <section class="panel"><h2>Recent activity</h2><?php foreach ($activities as $a): ?><div class="activity"><strong><?= e($a['user_name'] ?? 'System') ?></strong> <?= e($a['description']) ?><small><?= e($a['created_at']) ?></small></div><?php endforeach; ?></section>
</div>
<?php layout_footer(); ?>

