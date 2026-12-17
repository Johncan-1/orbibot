<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_user(); $uid = (int)$u['id'];
accrue_demo($uid);
$w = wallet($uid);
$today = (float)val('SELECT COALESCE(SUM(amount),0) FROM earnings WHERE user_id=? AND created_at>=CURDATE()', [$uid]);
$total = (float)val('SELECT COALESCE(SUM(amount),0) FROM earnings WHERE user_id=?', [$uid]);
$refE = (float)val("SELECT COALESCE(SUM(amount),0) FROM earnings WHERE user_id=? AND source='referral'", [$uid]);
$activeBots = (int)val("SELECT COUNT(*) FROM bot_activations WHERE user_id=? AND status='Active'", [$uid]);
$everBots = (int)val('SELECT COUNT(*) FROM bot_activations WHERE user_id=?', [$uid]);
$tx = rows('SELECT * FROM transactions WHERE user_id=? ORDER BY id DESC LIMIT 5', [$uid]);
$act = rows('SELECT l.*, p.name FROM bot_activity_log l JOIN bot_activations a ON a.id=l.activation_id JOIN bot_packages p ON p.id=a.package_id WHERE l.user_id=? ORDER BY l.id DESC LIMIT 5', [$uid]);
$pageTitle = 'Dashboard'; include __DIR__ . '/includes/header.php'; ?>
<div class="hero mb-3">
  <small class="opacity-75">Available wallet balance</small>
  <div class="balance"><?= money($w['balance']) ?></div>
  <div class="small mt-1 opacity-90"><i class="fa-solid fa-flask"></i> Simulated demo credits: <b><?= money($w['demo_balance']) ?></b> <span class="opacity-75">(not withdrawable)</span></div>
  <div class="mt-3 d-flex gap-2 flex-wrap" style="max-width:62%">
    <a class="btn btn-light-x btn-sm" href="<?= url('wallet.php#deposit') ?>"><i class="fa-solid fa-plus"></i> Deposit</a>
    <a class="btn btn-light-x btn-sm" href="<?= url('wallet.php#withdraw') ?>"><i class="fa-solid fa-arrow-up-from-bracket"></i> Withdraw</a>
  </div>
  <?= robot_svg(130) ?>
</div>
<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="card-x stat"><div class="ico"><i class="fa-solid fa-sun"></i></div><div><small>Today <?= simulated_badge() ?></small><b><?= money($today) ?></b></div></div></div>
  <div class="col-6 col-lg-3"><div class="card-x stat"><div class="ico"><i class="fa-solid fa-coins"></i></div><div><small>Total rewards <?= simulated_badge() ?></small><b><?= money($total) ?></b></div></div></div>
  <div class="col-6 col-lg-3"><div class="card-x stat"><div class="ico"><i class="fa-solid fa-robot"></i></div><div><small>Active bots</small><b><?= $activeBots ?></b></div></div></div>
  <div class="col-6 col-lg-3"><div class="card-x stat"><div class="ico"><i class="fa-solid fa-user-group"></i></div><div><small>Referral bonus <?= simulated_badge() ?></small><b><?= money($refE) ?></b></div></div></div>
</div>
<?php if ($activeBots === 0): ?>
<div class="card-x text-center mb-3">
  <h5 class="mb-1"><?= $everBots ? 'No bot is running' : 'Ready to start?' ?></h5>
  <p class="text-muted small">Bots in this demo produce <b>simulated</b> rewards only. They do not generate real money.</p>
  <a class="btn btn-grad" href="<?= url('bots.php') ?>"><i class="fa-solid fa-power-off"></i> <?= $everBots ? 'Activate a Bot' : 'Activate Your First Bot' ?></a>
</div>
<?php endif; ?>
<div class="row g-3">
  <div class="col-lg-7"><div class="card-x h-100">
    <div class="d-flex justify-content-between mb-2"><h6 class="mb-0">Recent transactions</h6><a href="<?= url('wallet.php') ?>" class="small">View all</a></div>
    <?php if (!$tx): ?><p class="text-muted small mb-0">No transactions yet.</p><?php endif; ?>
    <?php foreach ($tx as $t): ?>
    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
      <div><div class="fw-semibold text-capitalize"><?= e(str_replace('_', ' ', $t['type'])) ?></div><small class="text-muted"><?= e($t['reference_no']) ?> · <?= fdate($t['created_at']) ?></small></div>
      <div class="text-end"><div class="fw-bold <?= $t['direction'] === 'credit' ? 'text-success' : 'text-danger' ?>"><?= $t['direction'] === 'credit' ? '+' : '−' ?><?= money($t['amount']) ?></div><?= status_badge($t['status']) ?></div>
    </div><?php endforeach; ?>
  </div></div>
  <div class="col-lg-5"><div class="card-x h-100">
    <div class="d-flex justify-content-between mb-2"><h6 class="mb-0">Bot activity</h6><a href="<?= url('bots.php') ?>" class="small">Manage</a></div>
    <?php if (!$act): ?><p class="text-muted small mb-0">Activity from your bots will appear here.</p><?php endif; ?>
    <?php foreach ($act as $a): ?><div class="py-2 border-bottom small"><b><?= e($a['name']) ?></b> · <?= e($a['note']) ?><br><span class="text-muted"><?= fdate($a['created_at']) ?></span></div><?php endforeach; ?>
  </div></div>
</div>
<?php include __DIR__ . '/includes/footer.php';
