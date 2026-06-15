<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
query('UPDATE notifications SET is_read=1 WHERE user_id=?', [$user['id']]);
$items = all_rows('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC', [$user['id']]);
layout_header('Notifications', $user);
?>
<h1>Notifications</h1><section class="panel"><?php foreach ($items as $n): ?><a class="row" href="<?= e($n['link'] ?: '#') ?>"><strong><?= e($n['title']) ?></strong><span><?= e($n['body']) ?></span><small><?= e($n['created_at']) ?></small></a><?php endforeach; ?></section>
<?php layout_footer(); ?>

