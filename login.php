<?php
require_once __DIR__ . '/includes/functions.php';
if (user()) redirect('dashboard.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = strtolower(trim($_POST['email'] ?? '')); $pw = $_POST['password'] ?? '';
    $u = row("SELECT * FROM users WHERE email=? AND role='user'", [$email]);
    if ($u && $u['locked_until'] && strtotime($u['locked_until']) > time()) {
        $err = 'Too many failed attempts. Try again in a few minutes.';
    } elseif ($u && password_verify($pw, $u['password_hash'])) {
        if ($u['status'] !== 'active') { $err = 'This account is suspended. Contact support.'; }
        else {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$u['id'];
            q('UPDATE users SET failed_attempts=0, locked_until=NULL, last_login=NOW() WHERE id=?', [$u['id']]);
            log_activity((int)$u['id'], 'login', 'Signed in');
            redirect('dashboard.php');
        }
    } else {
        if ($u) q('UPDATE users SET failed_attempts=failed_attempts+1, locked_until=IF(failed_attempts+1>=5, DATE_ADD(NOW(), INTERVAL 15 MINUTE), NULL) WHERE id=?', [$u['id']]);
        $err = 'Incorrect email or password.';
    }
}
$pageTitle = 'Welcome back'; include __DIR__ . '/includes/auth_header.php'; ?>
<?php if ($err): ?><div class="alert alert-danger small"><?= e($err) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?>
  <div class="mb-3"><label class="form-label small">Email</label><input type="email" name="email" class="form-control" required autofocus></div>
  <div class="mb-2"><label class="form-label small">Password</label><input type="password" name="password" class="form-control" required></div>
  <div class="text-end small mb-3"><a href="<?= url('forgot_password.php') ?>">Forgot password?</a></div>
  <button class="btn btn-grad w-100" type="submit">Log in</button>
</form>
<p class="text-center small mt-3 mb-1">New here? <a href="<?= url('register.php') ?>">Create an account</a></p>
<p class="text-center small text-muted mb-0">Demo: demo@orbibot.local / Demo@12345 · <a href="<?= url('admin/login.php') ?>">Admin</a></p>
<?php include __DIR__ . '/includes/auth_footer.php';
