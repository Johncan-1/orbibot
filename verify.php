<?php
require_once __DIR__ . '/includes/functions.php';
[$id, $tok] = array_pad(explode('.', (string)($_GET['t'] ?? ''), 2), 2, '');
$u = row("SELECT * FROM users WHERE id=? AND role='user'", [(int)$id]);
if ($u && $u['verify_token_hash'] && hash_equals($u['verify_token_hash'], hash('sha256', $tok))) {
    mark_verified((int)$u['id']); log_activity((int)$u['id'], 'verify', 'Account verified');
    flash('success', 'Your account is verified. You can now log in.');
} elseif ($u && $u['email_verified']) { flash('info', 'This account is already verified.'); }
else flash('danger', 'This verification link is invalid or expired.');
redirect('login.php');
