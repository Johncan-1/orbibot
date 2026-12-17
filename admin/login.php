<?php
require_once __DIR__ . '/../includes/functions.php';
if (admin()) redirect('admin/index.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $a = row("SELECT * FROM users WHERE email=? AND role<>'user'", [strtolower(trim($_POST['email'] ?? ''))]);
    if ($a && $a['locked_until'] && strtotime($a['locked_until']) > time()) $err = 'Account temporarily locked after repeated failures. Try again later.';
    elseif ($a && $a['status'] === 'active' && password_verify($_POST['password'] ?? '', $a['password_hash'])) {
        session_regenerate_id(true); $_SESSION['admin_id'] = (int)$a['id'];
        q('UPDATE users SET failed_attempts=0, locked_until=NULL, last_login=NOW() WHERE id=?', [$a['id']]);
        admin_log((int)$a['id'], 'admin_login', 'Signed in'); redirect('admin/index.php');
    } else {
        if ($a) { q('UPDATE users SET failed_attempts=failed_attempts+1, locked_until=IF(failed_attempts+1>=5, DATE_ADD(NOW(), INTERVAL 15 MINUTE), NULL) WHERE id=?', [$a['id']]); admin_log((int)$a['id'], 'admin_login_failed', 'Bad password'); }
        $err = 'Incorrect credentials.';
    }
}
$pageTitle = 'Administrator login'; include __DIR__ . '/../includes/auth_header.php'; ?>
<?php if ($err): ?><div class="alert alert-danger small"><?= e($err) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?>
<div class="mb-3"><label class="form-label small">Staff email</label><input type="email" name="email" class="form-control" required autofocus></div>
<div class="mb-3"><label class="form-label small">Password</label><input type="password" name="password" class="form-control" required></div>
<button class="btn btn-grad w-100">Sign in</button></form>
<p class="text-center small text-muted mt-3 mb-0">Default: admin@orbibot.local / Admin@12345</p>
<?php include __DIR__ . '/../includes/auth_footer.php';
