<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$repos = $user['role'] === 'Admin'
    ? all_rows('SELECT r.*, u.name owner_name FROM repositories r JOIN users u ON u.id=r.owner_id ORDER BY r.updated_at DESC')
    : all_rows('SELECT r.*, u.name owner_name FROM repositories r JOIN users u ON u.id=r.owner_id JOIN repository_members m ON m.repository_id=r.id WHERE m.user_id=? ORDER BY r.updated_at DESC', [$user['id']]);
layout_header('Repositories', $user);
?>
<div class="page-head"><h1>Repositories</h1><a class="btn primary" href="create-repository.php">Create repository</a></div>
<div class="repo-list">
<?php foreach ($repos as $r): ?>
  <a class="repo-card" href="repository.php?id=<?= (int)$r['id'] ?>">
    <strong><?= e($r['name']) ?></strong>
    <span><?= e($r['description']) ?></span>
    <small><?= e($r['visibility']) ?> · Owner <?= e($r['owner_name']) ?> · Updated <?= e($r['updated_at']) ?></small>
  </a>
<?php endforeach; ?>
</div>
<?php layout_footer(); ?>

