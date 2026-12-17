<?php
require_once __DIR__ . '/../includes/functions.php';
$adm = require_admin(['finance']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!nonce_consume()) { flash('warning', 'Duplicate or expired submission ignored.'); redirect('admin/deposits.php'); }
    $act = $_POST['action'] ?? ''; $note = mb_substr(trim($_POST['note'] ?? ''), 0, 250);
    $pdo = db(); $pdo->beginTransaction();
    try {
        $d = row('SELECT * FROM deposit_requests WHERE id=? FOR UPDATE', [(int)($_POST['id'] ?? 0)]);
        if (!$d || $d['status'] !== 'Pending') throw new RuntimeException('Request is no longer pending.');
        if ($act === 'approve') {
            ensure_wallet((int)$d['user_id']);
            $bal = (float)val('SELECT balance FROM wallets WHERE user_id=? FOR UPDATE', [$d['user_id']]);
            $new = round($bal + (float)$d['amount'], 2);
            q('UPDATE wallets SET balance=? WHERE user_id=?', [$new, $d['user_id']]);
            q("UPDATE transactions SET status='Completed', balance_after=? WHERE id=?", [$new, $d['transaction_id']]);
            q("UPDATE deposit_requests SET status='Approved', admin_id=?, admin_note=?, processed_at=NOW() WHERE id=?", [$adm['id'], $note ?: null, $d['id']]);
            notify((int)$d['user_id'], 'Deposit approved', money($d['amount']) . ' was added to your wallet.', 'success');
            admin_log((int)$adm['id'], 'deposit_approved', '#' . $d['id'] . ' ' . number_format((float)$d['amount'], 2));
        } elseif ($act === 'reject') {
            q("UPDATE transactions SET status='Rejected' WHERE id=?", [$d['transaction_id']]);
            q("UPDATE deposit_requests SET status='Rejected', admin_id=?, admin_note=?, processed_at=NOW() WHERE id=?", [$adm['id'], $note ?: null, $d['id']]);
            notify((int)$d['user_id'], 'Deposit rejected', 'Your deposit request was rejected.' . ($note ? ' Reason: ' . $note : ''), 'danger');
            admin_log((int)$adm['id'], 'deposit_rejected', '#' . $d['id']);
        }
        $pdo->commit(); flash('success', $act === 'approve' ? 'Deposit approved and wallet credited.' : 'Deposit rejected.');
    } catch (Throwable $t) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('danger', e($t->getMessage())); }
    redirect('admin/deposits.php');
}
$fs = $_GET['status'] ?? 'Pending'; $where = '1=1'; $par = [];
if (in_array($fs, ['Pending', 'Approved', 'Rejected'], true)) { $where = 'd.status=?'; $par[] = $fs; }
$page = page_num(); $per = 15; $cnt = (int)val("SELECT COUNT(*) FROM deposit_requests d WHERE $where", $par);
$list = rows("SELECT d.*, u.full_name, u.account_id, t.reference_no FROM deposit_requests d JOIN users u ON u.id=d.user_id JOIN transactions t ON t.id=d.transaction_id WHERE $where ORDER BY d.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $par);
$pageTitle = 'Deposit requests'; include __DIR__ . '/inc_header.php'; ?>
<div class="btn-group btn-group-sm mb-3"><?php foreach (['Pending', 'Approved', 'Rejected', 'All'] as $s) echo '<a class="btn btn-outline-primary' . ($fs === $s ? ' active' : '') . '" href="?status=' . $s . '">' . $s . '</a>'; ?></div>
<div class="card-x"><div class="table-responsive"><table class="table small align-middle"><thead><tr><th>Ref</th><th>User</th><th>Amount</th><th>Method / payment ref</th><th>Status</th><th>Date</th><th style="min-width:230px">Action</th></tr></thead><tbody>
<?php foreach ($list as $d): ?><tr><td><?= e($d['reference_no']) ?></td><td><?= e($d['full_name']) ?><br><span class="text-muted"><?= e($d['account_id']) ?></span></td><td class="fw-bold"><?= money($d['amount']) ?></td><td><?= e($d['method']) ?><br><code><?= e($d['payment_reference']) ?></code><?= $d['note'] ? '<br>' . e($d['note']) : '' ?></td><td><?= status_badge($d['status']) ?><?= $d['admin_note'] ? '<br><small>' . e($d['admin_note']) . '</small>' : '' ?></td><td><?= fdate($d['created_at']) ?></td>
<td><?php if ($d['status'] === 'Pending'): ?><form method="post" class="d-flex gap-1"><?= csrf_field() . nonce_field() ?><input type="hidden" name="id" value="<?= $d['id'] ?>"><input name="note" class="form-control form-control-sm" placeholder="Note">
<button name="action" value="approve" class="btn btn-sm btn-success" data-confirm="Confirm the payment was received and credit the wallet?">✓</button><button name="action" value="reject" class="btn btn-sm btn-danger" data-confirm="Reject this deposit?">✕</button></form><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="7" class="text-center text-muted">Nothing here.</td></tr><?php endif; ?></tbody></table></div><?= pager($cnt, $per, $page, ['status' => $fs]) ?></div>
<?php include __DIR__ . '/inc_footer.php';
