<?php
require_once __DIR__ . '/../includes/functions.php';
$adm = require_admin(['support', 'finance']);
$canMoney = in_array($adm['role'], ['finance', 'superadmin'], true);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0); $act = $_POST['action'] ?? '';
    $t = row("SELECT * FROM users WHERE id=? AND role='user'", [$id]);
    if (!$t) { flash('danger', 'User not found.'); redirect('admin/users.php'); }
    if ($act === 'toggle') {
        $ns = $t['status'] === 'active' ? 'suspended' : 'active'; q('UPDATE users SET status=? WHERE id=?', [$ns, $id]);
        admin_log((int)$adm['id'], 'user_' . $ns, $t['account_id']); flash('success', 'User is now ' . $ns . '.');
    } elseif ($act === 'verify') { mark_verified($id); admin_log((int)$adm['id'], 'user_verified', $t['account_id']); flash('success', 'User verified.'); }
    elseif ($act === 'adjust' && $canMoney) {
        if (!nonce_consume()) { flash('warning', 'Duplicate submission ignored.'); redirect('admin/users.php?id=' . $id); }
        $amt = round((float)($_POST['amount'] ?? 0), 2); $dir = ($_POST['direction'] ?? '') === 'debit' ? 'debit' : 'credit'; $why = trim($_POST['reason'] ?? '');
        if ($amt <= 0 || $why === '') flash('danger', 'Enter an amount and a reason.');
        else try {
            $r = ledger_post($id, 'adjustment', $dir, $amt, 'Completed', 'Admin adjustment: ' . mb_substr($why, 0, 150));
            notify($id, 'Wallet adjustment', 'An administrator posted a ' . $dir . ' of ' . money($amt) . '. Reason: ' . $why, 'info');
            admin_log((int)$adm['id'], 'wallet_adjustment', $t['account_id'] . " $dir " . number_format($amt, 2) . " ($why) ref " . $r['ref']); flash('success', 'Adjustment posted: ' . e($r['ref']));
        } catch (RuntimeException $ex) { flash('danger', e($ex->getMessage())); }
    }
    redirect('admin/users.php?id=' . $id);
}
$pageTitle = 'Users';
if (isset($_GET['id']) && ($t = row("SELECT * FROM users WHERE id=? AND role='user'", [(int)$_GET['id']]))) {
    $w = wallet((int)$t['id']); $pageTitle = 'User ' . $t['account_id'];
    $tx = rows('SELECT * FROM transactions WHERE user_id=? ORDER BY id DESC LIMIT 10', [$t['id']]);
    $bots = rows('SELECT a.*, p.name FROM bot_activations a JOIN bot_packages p ON p.id=a.package_id WHERE a.user_id=? ORDER BY a.id DESC', [$t['id']]);
    include __DIR__ . '/inc_header.php'; ?>
<a href="users.php" class="small">&larr; All users</a>
<div class="row g-3 mt-1"><div class="col-lg-5"><div class="card-x"><h5><?= e($t['full_name']) ?> <?= status_badge($t['status']) ?></h5>
  <div class="small text-muted mb-2"><?= e($t['email']) ?> · <?= e($t['phone'] ?: 'no phone') ?><br>Joined <?= fdate($t['created_at']) ?> · Last login <?= fdate($t['last_login']) ?><br>Verified: <?= $t['email_verified'] ? 'yes' : 'no' ?> · Referral code <?= e($t['referral_code']) ?></div>
  <div>Wallet <b><?= money($w['balance']) ?></b> · Demo credits <b><?= money($w['demo_balance']) ?></b></div>
  <form method="post" class="mt-3 d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $t['id'] ?>">
    <button name="action" value="toggle" class="btn btn-sm btn-outline-<?= $t['status'] === 'active' ? 'danger' : 'success' ?>" data-confirm="Change this account's status?"><?= $t['status'] === 'active' ? 'Suspend' : 'Reactivate' ?></button>
    <?php if (!$t['email_verified']): ?><button name="action" value="verify" class="btn btn-sm btn-outline-primary">Mark verified</button><?php endif; ?></form></div>
  <?php if ($canMoney): ?><div class="card-x mt-3"><h6>Manual wallet adjustment</h6><form method="post"><?= csrf_field() . nonce_field() ?><input type="hidden" name="action" value="adjust"><input type="hidden" name="id" value="<?= $t['id'] ?>">
    <div class="row g-2"><div class="col-4"><select name="direction" class="form-select form-select-sm"><option value="credit">Credit</option><option value="debit">Debit</option></select></div><div class="col-8"><input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm" placeholder="Amount" required></div>
    <div class="col-12"><input name="reason" class="form-control form-control-sm" placeholder="Reason (required, audited)" required></div></div><button class="btn btn-grad btn-sm mt-2" data-confirm="Post this adjustment?">Post adjustment</button></form></div><?php endif; ?></div>
  <div class="col-lg-7"><div class="card-x mb-3"><h6>Recent transactions</h6><?php foreach ($tx as $x): ?><div class="d-flex justify-content-between small py-1 border-bottom"><span><?= e($x['reference_no']) ?> · <?= e($x['type']) ?></span><span><?= $x['direction'] === 'credit' ? '+' : '−' ?><?= money($x['amount']) ?> <?= status_badge($x['status']) ?></span></div><?php endforeach; ?></div>
  <div class="card-x"><h6>Bots</h6><?php foreach ($bots as $b): ?><div class="d-flex justify-content-between small py-1 border-bottom"><span><?= e($b['name']) ?> · <?= fdate($b['activated_at'], false) ?></span><span><?= status_badge($b['status']) ?></span></div><?php endforeach; ?><?php if (!$bots) echo '<span class="small text-muted">None.</span>'; ?></div></div></div>
<?php include __DIR__ . '/inc_footer.php'; exit; }
$s = trim($_GET['s'] ?? ''); $where = "u.role='user'"; $par = [];
if ($s !== '') { $where .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR u.account_id LIKE ?)'; $par = ["%$s%", "%$s%", "%$s%"]; }
$page = page_num(); $per = 15; $cnt = (int)val("SELECT COUNT(*) FROM users u WHERE $where", $par);
$list = rows("SELECT u.*, w.balance FROM users u LEFT JOIN wallets w ON w.user_id=u.id WHERE $where ORDER BY u.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $par);
include __DIR__ . '/inc_header.php'; ?>
<form class="mb-3 d-flex gap-2"><input name="s" value="<?= e($s) ?>" class="form-control" placeholder="Search name, email or account ID" style="max-width:360px"><button class="btn btn-grad">Search</button></form>
<div class="card-x"><div class="table-responsive"><table class="table small align-middle"><thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Balance</th><th>Verified</th><th>Status</th><th>Joined</th><th></th></tr></thead><tbody>
<?php foreach ($list as $u): ?><tr><td><?= e($u['account_id']) ?></td><td><?= e($u['full_name']) ?></td><td><?= e($u['email']) ?></td><td><?= money($u['balance'] ?? 0) ?></td><td><?= $u['email_verified'] ? '✓' : '—' ?></td><td><?= status_badge($u['status']) ?></td><td><?= fdate($u['created_at'], false) ?></td><td><a class="btn btn-sm btn-outline-primary" href="?id=<?= $u['id'] ?>">Open</a></td></tr><?php endforeach; ?></tbody></table></div><?= pager($cnt, $per, $page, ['s' => $s]) ?></div>
<?php include __DIR__ . '/inc_footer.php';
