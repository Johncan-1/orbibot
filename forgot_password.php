<?php
require_once __DIR__ . '/includes/functions.php';
$link = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $u = row("SELECT * FROM users WHERE email=? AND role='user' AND status='active'", [strtolower(trim($_POST['email'] ?? ''))]);
    if ($u) {
        $tok = bin2hex(random_bytes(20));
        q('UPDATE password_resets SET used=1 WHERE user_id=?', [$u['id']]);
        q('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 1 HOUR))', [$u['id'], hash('sha256', $tok)]);
        log_activity((int)$u['id'], 'password_reset_request', 'Reset link requested');
        $link = full_url('reset_password.php?t=' . $u['id'] . '.' . $tok);
    }
    flash('success', 'If that email is registered, a reset link has been generated (valid for 1 hour).' .
        ($link && setting('show_demo_links') === '1' ? ' <a href="' . e($link) . '">Reset now (demo mode)</a>' : ''));
    redirect('forgot_password.php');
}
$pageTitle = 'Forgot password'; include __DIR__ . '/includes/auth_header.php'; ?>
<form method="post"><?= csrf_field() ?>
  <div class="mb-3"><label class="form-label small">Your account email</label><input type="email" name="email" class="form-control" required></div>
  <button class="btn btn-grad w-100" type="submit">Send reset link</button>
</form>
<p class="text-center small mt-3 mb-0"><a href="<?= url('login.php') ?>">Back to login</a></p>
<?php include __DIR__ . '/includes/auth_footer.php';
