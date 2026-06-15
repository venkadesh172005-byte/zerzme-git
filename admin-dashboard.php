<?php
require_once __DIR__ . '/auth.php';
$user = require_admin();
$stats = [
    'Total users' => scalar('SELECT COUNT(*) FROM users'),
    'Total repositories' => scalar('SELECT COUNT(*) FROM repositories'),
    'Total commits' => scalar('SELECT COUNT(*) FROM commits'),
    'Total issues' => scalar('SELECT COUNT(*) FROM issues'),
];
$activities = all_rows('SELECT a.*, u.name user_name, r.name repo_name FROM activities a LEFT JOIN users u ON u.id=a.user_id LEFT JOIN repositories r ON r.id=a.repository_id ORDER BY a.created_at DESC LIMIT 20');
layout_header('Admin Dashboard', $user);
?>
<div class="page-head"><h1>Admin dashboard</h1><a class="btn" href="users.php">Manage users</a></div>
<div class="stats"><?php foreach ($stats as $k=>$v): ?><div><strong><?= $v ?></strong><span><?= e($k) ?></span></div><?php endforeach; ?></div>
<section class="panel"><h2>Activity timeline</h2><?php foreach ($activities as $a): ?><div class="activity"><strong><?= e($a['user_name'] ?? 'System') ?></strong> <?= e($a['description']) ?><small><?= e($a['repo_name'] ?? '') ?> <?= e($a['created_at']) ?></small></div><?php endforeach; ?></section>
<?php layout_footer(); ?>

