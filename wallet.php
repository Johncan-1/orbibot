<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_user(); $uid = (int)$u['id'];
$methods = ['GCash', 'Maya', 'Bank Transfer', 'Other'];
$minDep = (float)setting('min_deposit', 100); $minWd = (float)setting('min_withdrawal', 500); $feePct = (float)setting('withdrawal_fee_percent', 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!nonce_consume()) { flash('warning', 'That request was already submitted or has expired — no duplicate was created.'); redirect('wallet.php'); }
    $amount = round((float)($_POST['amount'] ?? 0), 2);
    $method = in_array($_POST['method'] ?? '', $methods, true) ? $_POST['method'] : '';
    try {
        if ($method === '') throw new RuntimeException('Choose a payment method.');
        $pdo = db(); $pdo->beginTransaction();
        try {
            if ($action === 'deposit') {
                $pref = trim($_POST['payment_reference'] ?? ''); $note = mb_substr(trim($_POST['note'] ?? ''), 0, 250);
                if ($amount < $minDep) throw new RuntimeException('Minimum deposit is ' . money($minDep) . '.');
                if ($amount > 10000000) throw new RuntimeException('Amount is too large.');
                if (!preg_match('/^[A-Za-z0-9\-_]{4,60}$/', $pref)) throw new RuntimeException('Enter the payment reference number (4–60 letters/numbers).');
                if (val('SELECT id FROM deposit_requests WHERE user_id=? AND payment_reference=?', [$uid, $pref])) throw new RuntimeException('That payment reference was already submitted.');
                $t = ledger_post($uid, 'deposit', 'credit', $amount, 'Pending', 'Deposit via ' . $method);
                q('INSERT INTO deposit_requests (user_id, transaction_id, amount, method, payment_reference, note) VALUES (?,?,?,?,?,?)', [$uid, $t['id'], $amount, $method, $pref, $note ?: null]);
                q('UPDATE transactions SET related_id=? WHERE id=?', [(int)$pdo->lastInsertId(), $t['id']]);
                log_activity($uid, 'deposit_request', $t['ref'] . ' ' . number_format($amount, 2));
                flash('success', 'Deposit request ' . e($t['ref']) . ' submitted. It will be credited after admin approval.');
            } elseif ($action === 'withdraw') {
                if (!$u['email_verified']) throw new RuntimeException('Verify your account before withdrawing.');
                $acct = trim($_POST['account_number'] ?? ''); $name = trim($_POST['account_name'] ?? '');
                if ($amount < $minWd) throw new RuntimeException('Minimum withdrawal is ' . money($minWd) . '.');
                if ($name === '' || mb_strlen($name) > 120 || !preg_match('/^[A-Za-z0-9\-\s.]{4,60}$/', $acct)) throw new RuntimeException('Enter a valid account name and number.');
                $fee = round($amount * $feePct / 100, 2); $net = round($amount - $fee, 2);
                $t = ledger_post($uid, 'withdrawal', 'debit', $amount, 'Pending', 'Withdrawal via ' . $method, $fee);   // funds are held immediately
                q('INSERT INTO withdrawal_requests (user_id, transaction_id, amount, fee, net_amount, method, account_name, account_number) VALUES (?,?,?,?,?,?,?,?)', [$uid, $t['id'], $amount, $fee, $net, $method, $name, $acct]);
                q('UPDATE transactions SET related_id=? WHERE id=?', [(int)$pdo->lastInsertId(), $t['id']]);
                log_activity($uid, 'withdraw_request', $t['ref'] . ' ' . number_format($amount, 2));
                flash('success', 'Withdrawal ' . e($t['ref']) . ' requested. ' . e(money($amount)) . ' is on hold; you will receive ' . e(money($net)) . ' after the ' . e(money($fee)) . ' fee once approved.');
            }
            $pdo->commit();
        } catch (Throwable $t) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $t; }
    } catch (RuntimeException $ex) { flash('danger', e($ex->getMessage())); }
    catch (PDOException $ex) { flash('danger', 'Could not save the request. It may be a duplicate.'); }
    redirect('wallet.php');
}
$w = wallet($uid);
$cred = (float)val("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id=? AND direction='credit' AND status IN ('Approved','Completed')", [$uid]);
$deb = (float)val("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id=? AND direction='debit' AND status IN ('Approved','Completed')", [$uid]);
$hold = (float)val("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id=? AND direction='debit' AND type='withdrawal' AND status='Pending'", [$uid]);
$fs = $_GET['status'] ?? ''; $where = 'user_id=?'; $par = [$uid];
if (in_array($fs, ['Pending', 'Approved', 'Rejected', 'Completed'], true)) { $where .= ' AND status=?'; $par[] = $fs; }
$page = page_num(); $per = 10; $cnt = (int)val("SELECT COUNT(*) FROM transactions WHERE $where", $par);
$tx = rows("SELECT * FROM transactions WHERE $where ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $par);
$pageTitle = 'Wallet'; include __DIR__ . '/includes/header.php'; ?>
<div class="hero mb-3"><small class="opacity-75">Available balance</small><div class="balance"><?= money($w['balance']) ?></div>
  <div class="small opacity-90 mt-1">On hold (pending withdrawals): <?= money($hold) ?></div></div>
<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="card-x stat"><div class="ico text-success"><i class="fa-solid fa-arrow-down"></i></div><div><small>Total credits</small><b><?= money($cred) ?></b></div></div></div>
  <div class="col-6 col-lg-3"><div class="card-x stat"><div class="ico text-danger"><i class="fa-solid fa-arrow-up"></i></div><div><small>Total debits</small><b><?= money($deb) ?></b></div></div></div>
  <div class="col-12 col-lg-6"><div class="card-x stat"><div class="ico"><i class="fa-solid fa-flask"></i></div><div><small>Simulated demo credits <?= simulated_badge() ?></small><b><?= money($w['demo_balance']) ?></b><small>Not real money · cannot be withdrawn</small></div></div></div>
</div>
<div class="row g-3 mb-3">
  <div class="col-lg-6" id="deposit"><div class="card-x"><h6>Deposit request</h6><p class="small text-muted"><?= e(setting('deposit_instructions')) ?></p>
    <form method="post"><?= csrf_field() . nonce_field() ?><input type="hidden" name="action" value="deposit">
      <div class="row g-2"><div class="col-6"><input type="number" step="0.01" min="<?= $minDep ?>" name="amount" class="form-control" placeholder="Amount (min <?= $minDep ?>)" required></div>
      <div class="col-6"><select name="method" class="form-select"><?php foreach ($methods as $m) echo '<option>' . e($m) . '</option>'; ?></select></div>
      <div class="col-12"><input name="payment_reference" class="form-control" placeholder="Payment reference no." required></div>
      <div class="col-12"><input name="note" class="form-control" placeholder="Note (optional)"></div></div>
      <button class="btn btn-grad mt-3 w-100" type="submit">Submit deposit request</button></form></div></div>
  <div class="col-lg-6" id="withdraw"><div class="card-x"><h6>Withdrawal request</h6>
    <p class="small text-muted"><?= e(setting('withdrawal_rules')) ?><br><b>Fee: <?= $feePct ?>%</b> · Minimum: <?= money($minWd) ?></p>
    <form method="post" id="wdForm"><?= csrf_field() . nonce_field() ?><input type="hidden" name="action" value="withdraw">
      <div class="row g-2"><div class="col-6"><input type="number" step="0.01" min="<?= $minWd ?>" max="<?= (float)$w['balance'] ?>" name="amount" id="wdAmt" class="form-control" placeholder="Amount" required></div>
      <div class="col-6"><select name="method" class="form-select"><?php foreach ($methods as $m) echo '<option>' . e($m) . '</option>'; ?></select></div>
      <div class="col-6"><input name="account_name" class="form-control" placeholder="Account name" required></div>
      <div class="col-6"><input name="account_number" class="form-control" placeholder="Account / mobile no." required></div></div>
      <div class="small mt-2 text-muted" id="wdNet">You will receive: —</div>
      <button class="btn btn-grad mt-2 w-100" type="submit" <?= $u['email_verified'] ? '' : 'disabled' ?>><?= $u['email_verified'] ? 'Request withdrawal' : 'Verify account to withdraw' ?></button></form></div></div>
</div>
<div class="card-x"><div class="d-flex justify-content-between align-items-center mb-2"><h6 class="mb-0">Transaction history</h6>
  <form method="get"><select name="status" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">All statuses</option><?php foreach (['Pending', 'Approved', 'Rejected', 'Completed'] as $s) echo '<option' . ($fs === $s ? ' selected' : '') . '>' . $s . '</option>'; ?></select></form></div>
  <div class="table-responsive"><table class="table align-middle small mb-0"><thead><tr><th>Reference</th><th>Type</th><th>Amount</th><th>Fee</th><th>Status</th><th>Date</th></tr></thead><tbody>
  <?php foreach ($tx as $t): ?><tr><td><?= e($t['reference_no']) ?></td><td class="text-capitalize"><?= e(str_replace('_', ' ', $t['type'])) ?></td>
    <td class="fw-bold <?= $t['direction'] === 'credit' ? 'text-success' : 'text-danger' ?>"><?= $t['direction'] === 'credit' ? '+' : '−' ?><?= money($t['amount']) ?></td><td><?= $t['fee'] > 0 ? money($t['fee']) : '—' ?></td><td><?= status_badge($t['status']) ?></td><td><?= fdate($t['created_at']) ?></td></tr><?php endforeach; ?>
  <?php if (!$tx): ?><tr><td colspan="6" class="text-center text-muted">No transactions found.</td></tr><?php endif; ?></tbody></table></div>
  <?= pager($cnt, $per, $page, ['status' => $fs]) ?></div>
<?php $pageScript = "<script>const a=document.getElementById('wdAmt');if(a)a.addEventListener('input',()=>{const v=parseFloat(a.value)||0;const f=v*$feePct/100;document.getElementById('wdNet').textContent=v?'Fee '+f.toFixed(2)+' · You will receive '+(v-f).toFixed(2):'You will receive: —';});</script>";
include __DIR__ . '/includes/footer.php';
