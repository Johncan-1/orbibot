<?php
require_once __DIR__ . '/../includes/functions.php';
$adm = require_admin(['finance']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!nonce_consume()) { flash('warning', 'Duplicate or expired submission ignored.'); redirect('admin/withdrawals.php'); }
    $act = $_POST['action'] ?? ''; $note = mb_substr(trim($_POST['note'] ?? ''), 0, 250);
    $pdo = db(); $pdo->beginTransaction();
    try {
        $w = row('SELECT * FROM withdrawal_requests WHERE id=? FOR UPDATE', [(int)($_POST['id'] ?? 0)]);
        if (!$w) throw new RuntimeException('Request not found.');
        if ($act === 'approve' && $w['status'] === 'Pending') {
            q("UPDATE withdrawal_requests SET status='Approved', admin_id=?, admin_note=?, processed_at=NOW() WHERE id=?", [$adm['id'], $note ?: null, $w['id']]);
            q("UPDATE transactions SET status='Approved' WHERE id=?", [$w['transaction_id']]);
            notify((int)$w['user_id'], 'Withdrawal approved', 'Your withdrawal of ' . money($w['amount']) . ' was approved and is being paid out.', 'info');
        } elseif ($act === 'complete' && $w['status'] === 'Approved') {
            q("UPDATE withdrawal_requests SET status='Completed', admin_note=COALESCE(?, admin_note), processed_at=NOW() WHERE id=?", [$note ?: null, $w['id']]);
            q("UPDATE transactions SET status='Completed' WHERE id=?", [$w['transaction_id']]);
            notify((int)$w['user_id'], 'Withdrawal completed', money($w['net_amount']) . ' has been sent to your ' . $w['method'] . ' account.', 'success');
        } elseif ($act === 'reject' && in_array($w['status'], ['Pending', 'Approved'], true)) {
            $bal = (float)val('SELECT balance FROM wallets WHERE user_id=? FOR UPDATE', [$w['user_id']]);
            $new = round($bal + (float)$w['amount'], 2);                                    // release the held funds
            q('UPDATE wallets SET balance=? WHERE user_id=?', [$new, $w['user_id']]);
            q("UPDATE transactions SET status='Rejected', balance_after=? WHERE id=?", [$new, $w['transaction_id']]);
            q("UPDATE withdrawal_requests SET status='Rejected', admin_id=?, admin_note=?, processed_at=NOW() WHERE id=?", [$adm['id'], $note ?: null, $w['id']]);
            notify((int)$w['user_id'], 'Withdrawal rejected', 'Your withdrawal was rejected and ' . money($w['amount']) . ' was returned to your wallet.' . ($note ? ' Reason: ' . $note : ''), 'danger');
        } else throw new RuntimeException('That action is not allowed for the current status.');
        admin_log((int)$adm['id'], 'withdrawal_' . $act, '#' . $w['id'] . ' ' . number_format((float)$w['amount'], 2));
        $pdo->commit(); flash('success', 'Withdrawal updated.');
    } catch (Throwable $t) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('danger', e($t->getMessage())); }
    redirect('admin/withdrawals.php');
}
$fs = $_GET['status'] ?? 'Pending'; $where = '1=1'; $par = [];
if (in_array($fs, ['Pending', 'Approved', 'Rejected', 'Completed'], true)) { $where = 'w.status=?'; $par[] = $fs; }
$page = page_num(); $per = 15; $cnt = (int)val("SELECT COUNT(*) FROM withdrawal_requests w WHERE $where", $par);
$list = rows("SELECT w.*, u.full_name, u.account_id, t.reference_no FROM withdrawal_requests w JOIN users u ON u.id=w.user_id JOIN transactions t ON t.id=w.transaction_id WHERE $where ORDER BY w.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $par);
$pageTitle = 'Withdrawal requests'; include __DIR__ . '/inc_header.php'; ?>
<div class="btn-group btn-group-sm mb-3"><?php foreach (['Pending', 'Approved', 'Completed', 'Rejected', 'All'] as $s) echo '<a class="btn btn-outline-primary' . ($fs === $s ? ' active' : '') . '" href="?status=' . $s . '">' . $s . '</a>'; ?></div>
<div class="card-x"><div class="table-responsive"><table class="table small align-middle"><thead><tr><th>Ref</th><th>User</th><th>Amount / fee / net</th><th>Pay to</th><th>Status</th><th>Date</th><th style="min-width:260px">Action</th></tr></thead><tbody>
<?php foreach ($list as $w): ?><tr><td><?= e($w['reference_no']) ?></td><td><?= e($w['full_name']) ?><br><span class="text-muted"><?= e($w['account_id']) ?></span></td><td><b><?= money($w['amount']) ?></b><br><span class="text-muted">fee <?= money($w['fee']) ?> · net <b><?= money($w['net_amount']) ?></b></span></td><td><?= e($w['method']) ?><br><?= e($w['account_name']) ?><br><code><?= e($w['account_number']) ?></code></td><td><?= status_badge($w['status']) ?><?= $w['admin_note'] ? '<br><small>' . e($w['admin_note']) . '</small>' : '' ?></td><td><?= fdate($w['created_at']) ?></td>
<td><?php if (in_array($w['status'], ['Pending', 'Approved'], true)): ?><form method="post" class="d-flex gap-1"><?= csrf_field() . nonce_field() ?><input type="hidden" name="id" value="<?= $w['id'] ?>"><input name="note" class="form-control form-control-sm" placeholder="Note">
<?php if ($w['status'] === 'Pending'): ?><button name="action" value="approve" class="btn btn-sm btn-info">Approve</button><?php else: ?><button name="action" value="complete" class="btn btn-sm btn-success" data-confirm="Mark as paid out?">Paid</button><?php endif; ?>
<button name="action" value="reject" class="btn btn-sm btn-danger" data-confirm="Reject and refund the held funds?">✕</button></form><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="7" class="text-center text-muted">Nothing here.</td></tr><?php endif; ?></tbody></table></div><?= pager($cnt, $per, $page, ['status' => $fs]) ?></div>
<?php include __DIR__ . '/inc_footer.php';
