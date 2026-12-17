<?php
require_once __DIR__ . '/../includes/functions.php';
$adm = require_admin(['finance']);
$where = '1=1'; $par = []; $f = ['status' => $_GET['status'] ?? '', 'type' => $_GET['type'] ?? '', 's' => trim($_GET['s'] ?? '')];
if (in_array($f['status'], ['Pending', 'Approved', 'Rejected', 'Completed'], true)) { $where .= ' AND t.status=?'; $par[] = $f['status']; }
if (in_array($f['type'], ['deposit', 'withdrawal', 'bot_activation', 'adjustment'], true)) { $where .= ' AND t.type=?'; $par[] = $f['type']; }
if ($f['s'] !== '') { $where .= ' AND (t.reference_no LIKE ? OR u.email LIKE ? OR u.account_id LIKE ?)'; array_push($par, "%{$f['s']}%", "%{$f['s']}%", "%{$f['s']}%"); }
$sql = "FROM transactions t JOIN users u ON u.id=t.user_id WHERE $where";
if (isset($_GET['csv'])) {
    admin_log((int)$adm['id'], 'export_transactions', json_encode($f));
    header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="transactions.csv"');
    $o = fopen('php://output', 'w'); fputcsv($o, ['Reference', 'Account', 'Email', 'Type', 'Direction', 'Amount', 'Fee', 'Status', 'Date']);
    foreach (rows("SELECT t.*, u.account_id, u.email $sql ORDER BY t.id DESC", $par) as $r) fputcsv($o, [$r['reference_no'], $r['account_id'], $r['email'], $r['type'], $r['direction'], $r['amount'], $r['fee'], $r['status'], $r['created_at']]);
    exit;
}
$page = page_num(); $per = 20; $cnt = (int)val("SELECT COUNT(*) $sql", $par);
$list = rows("SELECT t.*, u.account_id, u.full_name $sql ORDER BY t.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $par);
$pageTitle = 'Transactions'; include __DIR__ . '/inc_header.php'; ?>
<form class="row g-2 mb-3"><div class="col-md-3"><input name="s" value="<?= e($f['s']) ?>" class="form-control" placeholder="Reference, email, account ID"></div>
<div class="col-md-2"><select name="status" class="form-select"><option value="">All statuses</option><?php foreach (['Pending', 'Approved', 'Rejected', 'Completed'] as $s) echo '<option' . ($f['status'] === $s ? ' selected' : '') . '>' . $s . '</option>'; ?></select></div>
<div class="col-md-2"><select name="type" class="form-select"><option value="">All types</option><?php foreach (['deposit', 'withdrawal', 'bot_activation', 'adjustment'] as $s) echo '<option' . ($f['type'] === $s ? ' selected' : '') . '>' . $s . '</option>'; ?></select></div>
<div class="col-auto"><button class="btn btn-grad">Filter</button> <button name="csv" value="1" class="btn btn-outline-secondary">Export CSV</button></div></form>
<div class="card-x"><div class="table-responsive"><table class="table small align-middle"><thead><tr><th>Reference</th><th>User</th><th>Type</th><th>Amount</th><th>Fee</th><th>Balance after</th><th>Status</th><th>Date</th></tr></thead><tbody>
<?php foreach ($list as $t): ?><tr><td><?= e($t['reference_no']) ?></td><td><?= e($t['full_name']) ?> <span class="text-muted"><?= e($t['account_id']) ?></span></td><td><?= e($t['type']) ?></td><td class="<?= $t['direction'] === 'credit' ? 'text-success' : 'text-danger' ?> fw-bold"><?= $t['direction'] === 'credit' ? '+' : '−' ?><?= money($t['amount']) ?></td><td><?= money($t['fee']) ?></td><td><?= money($t['balance_after']) ?></td><td><?= status_badge($t['status']) ?></td><td><?= fdate($t['created_at']) ?></td></tr><?php endforeach; ?></tbody></table></div><?= pager($cnt, $per, $page, $f) ?></div>
<?php include __DIR__ . '/inc_footer.php';
