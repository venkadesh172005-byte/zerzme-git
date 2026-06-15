<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$commits = scalar('SELECT COUNT(*) FROM commits WHERE author_id=?', [$user['id']]);
$issues = scalar('SELECT COUNT(*) FROM issues WHERE assigned_to=?', [$user['id']]);
layout_header('Profile', $user);
?>
<section class="panel profile"><h1><?= e($user['name']) ?></h1><p><?= e($user['email']) ?></p><p><span class="status"><?= e($user['role']) ?></span></p><div class="stats"><div><strong><?= $commits ?></strong><span>Commits</span></div><div><strong><?= $issues ?></strong><span>Assigned issues</span></div></div><a class="btn" href="settings.php">Edit settings</a></section>
<?php layout_footer(); ?>

