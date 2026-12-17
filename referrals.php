<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_user(); $uid = (int)$u['id'];
$link = full_url('register.php?ref=' . $u['referral_code']);
$invited = (int)val('SELECT COUNT(*) FROM referrals WHERE referrer_id=?', [$uid]);
$rewarded = (int)val("SELECT COUNT(*) FROM referrals WHERE referrer_id=? AND status='Rewarded'", [$uid]);
$earn = (float)val("SELECT COALESCE(SUM(amount),0) FROM earnings WHERE user_id=? AND source='referral'", [$uid]);
$list = rows('SELECT r.*, u.full_name FROM referrals r JOIN users u ON u.id=r.referred_id WHERE r.referrer_id=? ORDER BY r.id DESC LIMIT 50', [$uid]);
$pageTitle = 'Referrals'; include __DIR__ . '/includes/header.php'; ?>
<div class="hero mb-3"><h5>Invite friends</h5><div class="small opacity-90 mb-2">Your referral code</div><div class="balance" style="font-size:2rem"><?= e($u['referral_code']) ?></div>
  <div class="input-group mt-3" style="max-width:520px"><input class="form-control" readonly value="<?= e($link) ?>" id="refLink"><button class="btn btn-light-x" type="button" data-copy="<?= e($link) ?>"><i class="fa-regular fa-copy"></i> Copy link</button></div></div>
<div class="row g-3 mb-3">
  <div class="col-4"><div class="card-x stat"><div class="ico"><i class="fa-solid fa-user-plus"></i></div><div><small>Invited</small><b><?= $invited ?></b></div></div></div>
  <div class="col-4"><div class="card-x stat"><div class="ico"><i class="fa-solid fa-check"></i></div><div><small>Verified</small><b><?= $rewarded ?></b></div></div></div>
  <div class="col-4"><div class="card-x stat"><div class="ico"><i class="fa-solid fa-gift"></i></div><div><small>Bonus <?= simulated_badge() ?></small><b><?= money($earn) ?></b></div></div></div></div>
<div class="disclosure mb-3"><b>How referral rewards work:</b> you receive a one-time flat simulated bonus of <b><?= money(setting('referral_reward')) ?></b> when a friend you invited verifies their account. There are no multi-level commissions, and rewards never depend on how much your friends deposit or spend.</div>
<div class="card-x"><h6>Referral activity</h6><div class="table-responsive"><table class="table small mb-0"><thead><tr><th>Friend</th><th>Joined</th><th>Status</th><th class="text-end">Bonus</th></tr></thead><tbody>
<?php foreach ($list as $r): $n = explode(' ', $r['full_name']); ?><tr><td><?= e($n[0] . ' ' . (isset($n[1]) ? mb_substr($n[1], 0, 1) . '.' : '')) ?></td><td><?= fdate($r['created_at'], false) ?></td><td><?= status_badge($r['status']) ?></td><td class="text-end"><?= $r['status'] === 'Rewarded' ? money($r['reward_amount']) : '—' ?></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="4" class="text-center text-muted">No referrals yet.</td></tr><?php endif; ?></tbody></table></div></div>
<?php include __DIR__ . '/includes/footer.php';
