<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_user(); $uid = (int)$u['id']; accrue_demo($uid);
$S = fn($cond) => (float)val("SELECT COALESCE(SUM(amount),0) FROM earnings WHERE user_id=? AND $cond", [$uid]);
$today = $S('created_at>=CURDATE()'); $week = $S('created_at>=DATE_SUB(CURDATE(), INTERVAL 6 DAY)');
$month = $S("created_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01')"); $all = $S('1=1');
$page = page_num(); $per = 12; $cnt = (int)val('SELECT COUNT(*) FROM earnings WHERE user_id=?', [$uid]);
$list = rows('SELECT * FROM earnings WHERE user_id=? ORDER BY id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), [$uid]);
$pageTitle = 'Earnings'; $useChart = true; include __DIR__ . '/includes/header.php'; ?>
<div class="disclosure mb-3"><i class="fa-solid fa-flask"></i> Everything on this page is a <b>simulation</b> for demonstration. Simulated rewards are not income, are not guaranteed and are not part of your withdrawable balance.</div>
<div class="row g-3 mb-3">
<?php foreach ([['Today', $today, 'fa-sun'], ['Last 7 days', $week, 'fa-calendar-week'], ['This month', $month, 'fa-calendar'], ['Total simulated', $all, 'fa-coins']] as [$l, $v, $i]): ?>
  <div class="col-6 col-lg-3"><div class="card-x stat"><div class="ico"><i class="fa-solid <?= $i ?>"></i></div><div><small><?= $l ?></small><b><?= money($v) ?></b></div></div></div><?php endforeach; ?>
</div>
<div class="card-x mb-3"><div class="d-flex justify-content-between align-items-center mb-2"><h6 class="mb-0">Simulated earnings chart</h6>
  <div class="btn-group btn-group-sm"><button class="btn btn-outline-primary active" data-days="7">7d</button><button class="btn btn-outline-primary" data-days="30">30d</button><button class="btn btn-outline-primary" data-days="90">90d</button></div></div>
  <canvas id="chart" height="110"></canvas></div>
<div class="card-x"><h6>Earnings history</h6><div class="table-responsive"><table class="table small align-middle mb-0"><thead><tr><th>Date</th><th>Source</th><th>Note</th><th class="text-end">Amount</th></tr></thead><tbody>
<?php foreach ($list as $r): ?><tr><td><?= fdate($r['created_at']) ?></td><td class="text-capitalize"><?= e($r['source']) ?></td><td><?= e($r['note']) ?> <?= $r['is_simulated'] ? simulated_badge() : '' ?></td><td class="text-end fw-bold"><?= money($r['amount']) ?></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="4" class="text-center text-muted">No rewards yet — activate a bot first.</td></tr><?php endif; ?></tbody></table></div><?= pager($cnt, $per, $page) ?></div>
<?php $pageScript = '<script>
let ch;function load(d){fetch("' . url('ajax/earnings_data.php') . '?days="+d,{credentials:"same-origin"}).then(r=>r.json()).then(j=>{
 if(ch)ch.destroy();ch=new Chart(document.getElementById("chart"),{type:"line",data:{labels:j.labels,datasets:[
 {label:"Bot rewards (simulated)",data:j.bot,borderColor:"#7c3aed",backgroundColor:"rgba(124,58,237,.15)",fill:true,tension:.35},
 {label:"Referral bonus (simulated)",data:j.referral,borderColor:"#3b82f6",tension:.35}]},options:{plugins:{legend:{position:"bottom"}},scales:{y:{beginAtZero:true}}}});});}
document.querySelectorAll("[data-days]").forEach(b=>b.onclick=()=>{document.querySelectorAll("[data-days]").forEach(x=>x.classList.remove("active"));b.classList.add("active");load(b.dataset.days);});load(7);</script>';
include __DIR__ . '/includes/footer.php';
