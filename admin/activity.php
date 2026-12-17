<?php
require_once __DIR__ . '/../includes/functions.php';
$adm = require_admin(['support']);
$tab = ($_GET['tab'] ?? 'users') === 'admin' ? 'admin' : 'users'; $page = page_num(); $per = 25;
if ($tab === 'admin') { $cnt = (int)val('SELECT COUNT(*) FROM admin_logs'); $list = rows("SELECT l.created_at, l.action, l.details, l.ip, u.full_name who FROM admin_logs l LEFT JOIN users u ON u.id=l.admin_id ORDER BY l.id DESC LIMIT $per OFFSET " . (($page - 1) * $per)); }
else { $cnt = (int)val('SELECT COUNT(*) FROM user_activity'); $list = rows("SELECT l.created_at, l.action, l.details, l.ip, u.full_name who FROM user_activity l JOIN users u ON u.id=l.user_id ORDER BY l.id DESC LIMIT $per OFFSET " . (($page - 1) * $per)); }
$pageTitle = 'Activity & audit logs'; include __DIR__ . '/inc_header.php'; ?>
<ul class="nav nav-pills mb-3"><li class="nav-item"><a class="nav-link <?= $tab === 'users' ? 'active' : '' ?>" href="?tab=users">User activity</a></li><li class="nav-item"><a class="nav-link <?= $tab === 'admin' ? 'active' : '' ?>" href="?tab=admin">Admin audit log</a></li></ul>
<div class="card-x"><div class="table-responsive"><table class="table small"><thead><tr><th>When</th><th>Who</th><th>Action</th><th>Details</th><th>IP</th></tr></thead><tbody>
<?php foreach ($list as $r): ?><tr><td><?= fdate($r['created_at']) ?></td><td><?= e($r['who'] ?? 'system') ?></td><td><?= e($r['action']) ?></td><td><?= e($r['details']) ?></td><td><?= e($r['ip']) ?></td></tr><?php endforeach; ?></tbody></table></div><?= pager($cnt, $per, $page, ['tab' => $tab]) ?></div>
<?php include __DIR__ . '/inc_footer.php';
