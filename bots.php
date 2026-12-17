<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_user(); $uid = (int)$u['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!nonce_consume()) { flash('warning', 'That request was already submitted or expired.'); redirect('bots.php'); }
    try {
        if ($action === 'activate') {
            $pkg = row('SELECT * FROM bot_packages WHERE id=? AND is_active=1', [(int)($_POST['package_id'] ?? 0)]);
            if (!$pkg) throw new RuntimeException('Package not available.');
            $pdo = db(); $pdo->beginTransaction();
            try {
                q('SELECT id FROM wallets WHERE user_id=? FOR UPDATE', [$uid]);   // serialise concurrent activations
                if (val("SELECT id FROM bot_activations WHERE user_id=? AND package_id=? AND status='Active'", [$uid, $pkg['id']]))
                    throw new RuntimeException('You already have this bot running.');
                $price = (float)$pkg['price'];
                if ($price > 0) ledger_post($uid, 'bot_activation', 'debit', $price, 'Completed', 'Activation: ' . $pkg['name'], 0.0, (int)$pkg['id']);
                $exp = $pkg['duration_days'] ? date('Y-m-d H:i:s', strtotime('+' . (int)$pkg['duration_days'] . ' days')) : null;
                q("INSERT INTO bot_activations (user_id, package_id, price_paid, status, activated_at, expires_at, last_accrual_at) VALUES (?,?,?,'Active',NOW(),?,NOW())", [$uid, $pkg['id'], $price, $exp]);
                $aid = (int)$pdo->lastInsertId();
                q('INSERT INTO bot_activity_log (activation_id, user_id, event, note) VALUES (?,?,?,?)', [$aid, $uid, 'activated', 'Bot activated for ' . number_format($price, 2)]);
                log_activity($uid, 'bot_activate', $pkg['name']);
                notify($uid, 'Bot activated', $pkg['name'] . ' is now running. Rewards are simulated.', 'success');
                $pdo->commit();
            } catch (Throwable $t) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $t; }
            flash('success', e($pkg['name']) . ' activated.');
        } elseif ($action === 'deactivate' || $action === 'reactivate') {
            accrue_demo($uid);
            $a = row('SELECT a.*, p.name FROM bot_activations a JOIN bot_packages p ON p.id=a.package_id WHERE a.id=? AND a.user_id=?', [(int)($_POST['activation_id'] ?? 0), $uid]);
            if (!$a) throw new RuntimeException('Bot not found.');
            if ($action === 'deactivate' && $a['status'] === 'Active') {
                q("UPDATE bot_activations SET status='Inactive' WHERE id=?", [$a['id']]);
                q('INSERT INTO bot_activity_log (activation_id, user_id, event, note) VALUES (?,?,?,?)', [$a['id'], $uid, 'deactivated', 'Bot paused by you (activation fee is not refunded)']);
                flash('info', e($a['name']) . ' paused.');
            } elseif ($action === 'reactivate' && $a['status'] === 'Inactive') {
                if ($a['expires_at'] && strtotime($a['expires_at']) <= time()) throw new RuntimeException('This bot has expired.');
                if (val("SELECT id FROM bot_activations WHERE user_id=? AND package_id=? AND status='Active'", [$uid, $a['package_id']])) throw new RuntimeException('Another copy of this bot is already running.');
                q("UPDATE bot_activations SET status='Active', last_accrual_at=NOW() WHERE id=?", [$a['id']]);
                q('INSERT INTO bot_activity_log (activation_id, user_id, event, note) VALUES (?,?,?,?)', [$a['id'], $uid, 'reactivated', 'Bot resumed']);
                flash('success', e($a['name']) . ' resumed.');
            }
            log_activity($uid, 'bot_' . $action, $a['name']);
        }
    } catch (RuntimeException $ex) { flash('danger', e($ex->getMessage())); }
    redirect('bots.php');
}
accrue_demo($uid);
$w = wallet($uid);
$mine = rows('SELECT a.*, p.name, p.icon, p.demo_daily_reward FROM bot_activations a JOIN bot_packages p ON p.id=a.package_id WHERE a.user_id=? ORDER BY a.id DESC', [$uid]);
$pkgs = rows('SELECT * FROM bot_packages WHERE is_active=1 ORDER BY sort_order, id');
$hist = rows('SELECT l.*, p.name FROM bot_activity_log l JOIN bot_activations a ON a.id=l.activation_id JOIN bot_packages p ON p.id=a.package_id WHERE l.user_id=? ORDER BY l.id DESC LIMIT 15', [$uid]);
$pageTitle = 'My Bots'; include __DIR__ . '/includes/header.php'; ?>
<div class="disclosure mb-3"><i class="fa-solid fa-triangle-exclamation"></i> <b>Please read:</b> activation fees are real wallet debits and are <b>not refundable</b>. Rewards shown are <b>simulated demo credits</b> for illustration only — they are not profit, are not guaranteed, and cannot be withdrawn.</div>
<h5>My bots</h5>
<?php if (!$mine): ?><div class="card-x text-muted mb-3">You have not activated a bot yet. Choose a package below.</div><?php endif; ?>
<div class="row g-3 mb-4">
<?php foreach ($mine as $a): ?>
  <div class="col-md-6"><div class="card-x">
    <div class="d-flex gap-3"><div class="bot-icon"><i class="fa-solid <?= e($a['icon']) ?>"></i></div>
      <div class="flex-grow-1"><div class="d-flex justify-content-between"><b><?= e($a['name']) ?></b><?= status_badge($a['status']) ?></div>
      <div class="small text-muted">Activated <?= fdate($a['activated_at']) ?><br>Expires <?= $a['expires_at'] ? fdate($a['expires_at']) : 'never' ?></div>
      <div class="small mt-1">Simulated earned: <b><?= money($a['total_demo_earned']) ?></b> <?= simulated_badge() ?></div></div></div>
    <?php if ($a['status'] !== 'Expired'): ?>
    <form method="post" class="mt-3"><?= csrf_field() . nonce_field() ?><input type="hidden" name="activation_id" value="<?= $a['id'] ?>">
      <?php if ($a['status'] === 'Active'): ?><button name="action" value="deactivate" class="btn btn-outline-danger btn-sm" data-confirm="Pause this bot? The activation fee is not refunded.">Deactivate</button>
      <?php else: ?><button name="action" value="reactivate" class="btn btn-grad btn-sm">Reactivate</button><?php endif; ?>
    </form><?php endif; ?>
  </div></div>
<?php endforeach; ?></div>
<h5>Available packages <small class="text-muted fs-6">· wallet <?= money($w['balance']) ?></small></h5>
<div class="row g-3 mb-4">
<?php foreach ($pkgs as $p): $running = (bool)array_filter($mine, fn($m) => $m['package_id'] == $p['id'] && $m['status'] === 'Active'); ?>
  <div class="col-md-6 col-lg-3"><div class="card-x bot-card h-100 d-flex flex-column">
    <div class="bot-icon mb-2"><i class="fa-solid <?= e($p['icon']) ?>"></i></div>
    <b><?= e($p['name']) ?></b><p class="small text-muted flex-grow-1"><?= e($p['description']) ?></p>
    <div class="small">Activation price: <b><?= $p['price'] > 0 ? money($p['price']) : 'Free' ?></b><br>Duration: <?= $p['duration_days'] ? (int)$p['duration_days'] . ' days' : 'No expiry' ?><br>Demo reward: <?= money($p['demo_daily_reward']) ?>/day <?= simulated_badge() ?></div>
    <form method="post" class="mt-3"><?= csrf_field() . nonce_field() ?><input type="hidden" name="package_id" value="<?= $p['id'] ?>">
      <button name="action" value="activate" class="btn btn-grad w-100 btn-sm" <?= $running ? 'disabled' : '' ?> <?= $p['price'] > 0 ? 'data-confirm="Activate for ' . e(money($p['price'])) . '? This fee is non-refundable."' : '' ?>><?= $running ? 'Running' : 'Activate' ?></button></form>
  </div></div>
<?php endforeach; ?></div>
<div class="card-x"><h6>Bot activity history</h6>
<?php if (!$hist): ?><p class="small text-muted mb-0">Nothing yet.</p><?php endif; ?>
<?php foreach ($hist as $h): ?><div class="small py-1 border-bottom"><b><?= e($h['name']) ?></b> · <?= e($h['note']) ?> <span class="text-muted float-end"><?= fdate($h['created_at']) ?></span></div><?php endforeach; ?></div>
<?php include __DIR__ . '/includes/footer.php';
