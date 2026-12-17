<?php
require_once __DIR__ . '/../includes/functions.php';
$adm = require_admin(['support']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = row('SELECT a.*, p.name FROM bot_activations a JOIN bot_packages p ON p.id=a.package_id WHERE a.id=?', [(int)($_POST['id'] ?? 0)]);
    if ($a) {
        if (($_POST['action'] ?? '') === 'deactivate' && $a['status'] === 'Active') { accrue_demo((int)$a['user_id']); q("UPDATE bot_activations SET status='Inactive' WHERE id=?", [$a['id']]); $ev = 'Bot deactivated by administrator'; }
        elseif (($_POST['action'] ?? '') === 'activate' && $a['status'] === 'Inactive' && (!$a['expires_at'] || strtotime($a['expires_at']) > time())) { q("UPDATE bot_activations SET status='Active', last_accrual_at=NOW() WHERE id=?", [$a['id']]); $ev = 'Bot re-enabled by administrator'; }
        if (!empty($ev)) { q('INSERT INTO bot_activity_log (activation_id, user_id, event, note) VALUES (?,?,?,?)', [$a['id'], $a['user_id'], 'admin', $ev]); admin_log((int)$adm['id'], 'activation_changed', '#' . $a['id'] . ' ' . $ev); flash('success', 'Updated.'); }
    }
    redirect('admin/activations.php');
}
$fs = $_GET['status'] ?? ''; $where = '1=1'; $par = [];
if (in_array($fs, ['Active', 'Inactive', 'Expired'], true)) { $where = 'a.status=?'; $par[] = $fs; }
$page = page_num(); $per = 20; $cnt = (int)val("SELECT COUNT(*) FROM bot_activations a WHERE $where", $par);
$list = rows("SELECT a.*, p.name, u.full_name, u.account_id FROM bot_activations a JOIN bot_packages p ON p.id=a.package_id JOIN users u ON u.id=a.user_id WHERE $where ORDER BY a.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $par);
$pageTitle = 'Bot activations'; include __DIR__ . '/inc_header.php'; ?>
<div class="btn-group btn-group-sm mb-3"><?php foreach (['' => 'All', 'Active' => 'Active', 'Inactive' => 'Inactive', 'Expired' => 'Expired'] as $k => $l) echo '<a class="btn btn-outline-primary' . ($fs === $k ? ' active' : '') . '" href="?status=' . $k . '">' . $l . '</a>'; ?></div>
<div class="card-x"><div class="table-responsive"><table class="table small align-middle"><thead><tr><th>User</th><th>Bot</th><th>Paid</th><th>Status</th><th>Activated</th><th>Expires</th><th>Simulated earned</th><th></th></tr></thead><tbody>
<?php foreach ($list as $a): ?><tr><td><?= e($a['full_name']) ?><br><span class="text-muted"><?= e($a['account_id']) ?></span></td><td><?= e($a['name']) ?></td><td><?= money($a['price_paid']) ?></td><td><?= status_badge($a['status']) ?></td><td><?= fdate($a['activated_at']) ?></td><td><?= fdate($a['expires_at'], false) ?></td><td><?= money($a['total_demo_earned']) ?></td>
<td><?php if (in_array($a['status'], ['Active', 'Inactive'], true)): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><button name="action" value="<?= $a['status'] === 'Active' ? 'deactivate' : 'activate' ?>" class="btn btn-sm btn-outline-<?= $a['status'] === 'Active' ? 'danger' : 'success' ?>"><?= $a['status'] === 'Active' ? 'Deactivate' : 'Activate' ?></button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?= pager($cnt, $per, $page, ['status' => $fs]) ?></div>
<?php include __DIR__ . '/inc_footer.php';
