<?php
require_once __DIR__ . '/../includes/functions.php';
$adm = require_admin();
$c = fn($sql) => (float)val($sql);
$stats = [
  ['Users', (int)$c("SELECT COUNT(*) FROM users WHERE role='user'"), 'fa-users'],
  ['Active bots', (int)$c("SELECT COUNT(*) FROM bot_activations WHERE status='Active'"), 'fa-robot'],
  ['Pending deposits', (int)$c("SELECT COUNT(*) FROM deposit_requests WHERE status='Pending'"), 'fa-arrow-down'],
  ['Pending withdrawals', (int)$c("SELECT COUNT(*) FROM withdrawal_requests WHERE status IN ('Pending','Approved')"), 'fa-arrow-up'],
  ['Deposits received', money($c("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type='deposit' AND status='Completed'")), 'fa-sack-dollar'],
  ['Withdrawals paid', money($c("SELECT COALESCE(SUM(net_amount),0) FROM withdrawal_requests WHERE status='Completed'")), 'fa-money-bill-transfer'],
  ['Fees collected', money($c("SELECT COALESCE(SUM(fee),0) FROM withdrawal_requests WHERE status='Completed'")), 'fa-percent'],
  ['Simulated credits issued', money($c('SELECT COALESCE(SUM(amount),0) FROM earnings')), 'fa-flask'],
];
$labels = $dep = $reg = [];
$d1 = $d2 = [];
foreach (rows("SELECT DATE(created_at) d, SUM(amount) s FROM transactions WHERE type='deposit' AND status='Completed' AND created_at>=DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY d") as $r) $d1[$r['d']] = (float)$r['s'];
foreach (rows("SELECT DATE(created_at) d, COUNT(*) s FROM users WHERE role='user' AND created_at>=DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY d") as $r) $d2[$r['d']] = (int)$r['s'];
for ($i = 13; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $labels[] = date('M j', strtotime($d)); $dep[] = $d1[$d] ?? 0; $reg[] = $d2[$d] ?? 0; }
$recent = rows('SELECT t.*, u.full_name FROM transactions t JOIN users u ON u.id=t.user_id ORDER BY t.id DESC LIMIT 8');
$pageTitle = 'Dashboard'; $useChart = true; include __DIR__ . '/inc_header.php'; ?>
<div class="row g-3 mb-3"><?php foreach ($stats as [$l, $v, $i]): ?><div class="col-6 col-xl-3"><div class="card-x stat"><div class="ico"><i class="fa-solid <?= $i ?>"></i></div><div><small><?= $l ?></small><b><?= $v ?></b></div></div></div><?php endforeach; ?></div>
<div class="row g-3"><div class="col-lg-7"><div class="card-x"><h6>Last 14 days: completed deposits and signups</h6><canvas id="c" height="120"></canvas></div></div>
<div class="col-lg-5"><div class="card-x"><h6>Latest transactions</h6><?php foreach ($recent as $t): ?><div class="d-flex justify-content-between small py-1 border-bottom"><span><?= e($t['full_name']) ?> · <span class="text-capitalize"><?= e(str_replace('_', ' ', $t['type'])) ?></span></span><span><?= money($t['amount']) ?> <?= status_badge($t['status']) ?></span></div><?php endforeach; ?></div></div></div>
<?php $pageScript = '<script>new Chart(document.getElementById("c"),{data:{labels:' . json_encode($labels) . ',datasets:[{type:"bar",label:"Deposits",data:' . json_encode($dep) . ',backgroundColor:"rgba(124,58,237,.6)",yAxisID:"y"},{type:"line",label:"New users",data:' . json_encode($reg) . ',borderColor:"#3b82f6",yAxisID:"y1"}]},options:{scales:{y:{beginAtZero:true},y1:{position:"right",beginAtZero:true,grid:{drawOnChartArea:false},ticks:{precision:0}}}}});</script>';
include __DIR__ . '/inc_footer.php';
