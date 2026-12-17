<?php
require_once __DIR__ . '/includes/functions.php';
[$id, $tok] = array_pad(explode('.', (string)($_GET['t'] ?? ''), 2), 2, '');
$pr = row('SELECT * FROM password_resets WHERE user_id=? AND token_hash=? AND used=0 AND expires_at>NOW()', [(int)$id, hash('sha256', $tok)]);
if (!$pr) { flash('danger', 'This reset link is invalid or has expired.'); redirect('forgot_password.php'); }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $pw = $_POST['password'] ?? '';
    if (!valid_password($pw)) $err = 'Password must be 8+ characters with a letter and a number.';
    elseif ($pw !== ($_POST['confirm'] ?? '')) $err = 'Passwords do not match.';
    else {
        q('UPDATE users SET password_hash=?, failed_attempts=0, locked_until=NULL WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $pr['user_id']]);
        q('UPDATE password_resets SET used=1 WHERE id=?', [$pr['id']]);
        log_activity((int)$pr['user_id'], 'password_reset', 'Password was reset');
        flash('success', 'Password updated. You can log in now.'); redirect('login.php');
    }
}
$pageTitle = 'Set a new password'; include __DIR__ . '/includes/auth_header.php'; ?>
<?php if ($err): ?><div class="alert alert-danger small"><?= e($err) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?>
  <div class="mb-2"><label class="form-label small">New password</label><input type="password" name="password" class="form-control" required></div>
  <div class="mb-3"><label class="form-label small">Confirm password</label><input type="password" name="confirm" class="form-control" required></div>
  <button class="btn btn-grad w-100" type="submit">Update password</button>
</form>
<?php include __DIR__ . '/includes/auth_footer.php';
