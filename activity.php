<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_user(); $page = page_num(); $per = 20;
$cnt = (int)val('SELECT COUNT(*) FROM user_activity WHERE user_id=?', [$u['id']]);
$list = rows('SELECT * FROM user_activity WHERE user_id=? ORDER BY id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), [$u['id']]);
$pageTitle = 'Account activity'; include __DIR__ . '/includes/header.php'; ?>
<div class="card-x"><h6>Account activity</h6><div class="table-responsive"><table class="table small mb-0"><thead><tr><th>When</th><th>Action</th><th>Details</th><th>IP</th></tr></thead><tbody>
<?php foreach ($list as $r): ?><tr><td><?= fdate($r['created_at']) ?></td><td><?= e(str_replace('_', ' ', $r['action'])) ?></td><td><?= e($r['details']) ?></td><td><?= e($r['ip']) ?></td></tr><?php endforeach; ?></tbody></table></div><?= pager($cnt, $per, $page) ?></div>
<?php include __DIR__ . '/includes/footer.php';
