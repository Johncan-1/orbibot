<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_user(); $uid = (int)$u['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') { q('UPDATE notifications SET is_read=1 WHERE user_id=?', [$uid]); redirect('notifications.php'); }
$list = rows('SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 50', [$uid]);
$pageTitle = 'Notifications'; include __DIR__ . '/includes/header.php'; ?>
<div class="d-flex justify-content-between align-items-center mb-3"><h5 class="mb-0">Notifications</h5>
<form method="post"><?= csrf_field() ?><button class="btn btn-sm btn-outline-primary">Mark all as read</button></form></div>
<?php foreach ($list as $n): ?><div class="card-x mb-2 <?= $n['is_read'] ? 'opacity-75' : '' ?>"><div class="d-flex justify-content-between"><b><i class="fa-solid fa-circle-info text-<?= $n['type'] === 'info' ? 'primary' : e($n['type']) ?>"></i> <?= e($n['title']) ?></b><small class="text-muted"><?= fdate($n['created_at']) ?></small></div><div class="small"><?= e($n['message']) ?></div></div><?php endforeach; ?>
<?php if (!$list): ?><div class="card-x text-muted">You're all caught up.</div><?php endif; ?>
<?php include __DIR__ . '/includes/footer.php';
