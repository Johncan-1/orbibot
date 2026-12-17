<?php
require_once __DIR__ . '/../includes/functions.php';
$adm = require_admin(['finance']);
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-01');
$to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : date('Y-m-d');
$p = [$from, $to];
$S = fn($sql) => val($sql . ' AND DATE(created_at) BETWEEN ? AND ?', $p);
$rep = [
  'New users' => (int)$S("SELECT COUNT(*) FROM users WHERE role='user'"),
  'Deposits completed (count)' => (int)$S("SELECT COUNT(*) FROM transactions WHERE type='deposit' AND status='Completed'"),
  'Deposits completed (amount)' => money($S("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type='deposit' AND status='Completed'")),
  'Withdrawals completed (gross)' => money($S("SELECT COALESCE(SUM(amount),0) FROM withdrawal_requests WHERE status='Completed' AND 1=1")),
  'Withdrawal fees collected' => money($S("SELECT COALESCE(SUM(fee),0) FROM withdrawal_requests WHERE status='Completed'")),
  'Bot activations' => (int)val('SELECT COUNT(*) FROM bot_activations WHERE DATE(activated_at) BETWEEN ? AND ?', $p),
  'Activation fees collected' => money($S("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type='bot_activation' AND status='Completed'")),
  'Simulated rewards issued (not real money)' => money($S('SELECT COALESCE(SUM(amount),0) FROM earnings WHERE 1=1')),
  'Rejected requests' => (int)$S("SELECT COUNT(*) FROM transactions WHERE status='Rejected'"),
];
if (isset($_GET['csv'])) {
    admin_log((int)$adm['id'], 'export_report', "$from to $to");
    header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="report_' . $from . '_' . $to . '.csv"');
    $o = fopen('php://output', 'w'); fputcsv($o, ['Metric', 'Value', "$from to $to"]); foreach ($rep as $k => $v) fputcsv($o, [$k, $v]); exit;
}
$pageTitle = 'Reports'; include __DIR__ . '/inc_header.php'; ?>
<form class="row g-2 mb-3"><div class="col-auto"><input type="date" name="from" value="<?= e($from) ?>" class="form-control"></div><div class="col-auto"><input type="date" name="to" value="<?= e($to) ?>" class="form-control"></div><div class="col-auto"><button class="btn btn-grad">Generate</button> <button name="csv" value="1" class="btn btn-outline-secondary">Download CSV</button></div></form>
<div class="card-x" style="max-width:640px"><table class="table mb-0"><?php foreach ($rep as $k => $v): ?><tr><td><?= e($k) ?></td><td class="text-end fw-bold"><?= e($v) ?></td></tr><?php endforeach; ?></table></div>
<?php include __DIR__ . '/inc_footer.php';
