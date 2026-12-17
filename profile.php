<?php
require_once __DIR__ . '/includes/functions.php';
$u = require_user(); $uid = (int)$u['id']; $link = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';
    if ($a === 'profile') {
        $n = trim($_POST['full_name'] ?? ''); $p = trim($_POST['phone'] ?? '');
        if (mb_strlen($n) < 2 || mb_strlen($n) > 100) flash('danger', 'Enter a valid name.');
        elseif ($p !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $p)) flash('danger', 'Phone number format is invalid.');
        else { q('UPDATE users SET full_name=?, phone=? WHERE id=?', [$n, $p ?: null, $uid]); log_activity($uid, 'profile_update', 'Profile updated'); flash('success', 'Profile saved.'); }
    } elseif ($a === 'password') {
        $new = $_POST['new_password'] ?? '';
        if (!password_verify($_POST['current_password'] ?? '', $u['password_hash'])) flash('danger', 'Current password is incorrect.');
        elseif (!valid_password($new)) flash('danger', 'New password needs 8+ characters with a letter and a number.');
        elseif ($new !== ($_POST['confirm_password'] ?? '')) flash('danger', 'New passwords do not match.');
        else { q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $uid]); session_regenerate_id(true); log_activity($uid, 'password_change', 'Password changed'); flash('success', 'Password changed.'); }
    } elseif ($a === 'verify' && !$u['email_verified']) {
        $l = make_verify_link($uid);
        flash('success', 'Verification link generated.' . (setting('show_demo_links') === '1' ? ' <a href="' . e($l) . '">Verify now (demo mode)</a>' : ''));
    }
    redirect('profile.php');
}
$pageTitle = 'Profile'; include __DIR__ . '/includes/header.php'; ?>
<div class="row g-3">
 <div class="col-lg-6"><div class="card-x"><h6>Profile</h6><p class="small text-muted mb-2">Account ID <b><?= e($u['account_id']) ?></b> · <?= e($u['email']) ?> · <?= $u['email_verified'] ? '<span class="badge bg-success">Verified</span>' : '<span class="badge bg-warning text-dark">Not verified</span>' ?></p>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
  <input class="form-control mb-2" name="full_name" value="<?= e($u['full_name']) ?>" required><input class="form-control mb-3" name="phone" value="<?= e($u['phone']) ?>" placeholder="Phone">
  <button class="btn btn-grad">Save profile</button></form>
  <?php if (!$u['email_verified']): ?><form method="post" class="mt-3"><?= csrf_field() ?><input type="hidden" name="action" value="verify"><button class="btn btn-outline-primary btn-sm">Send verification link</button></form><?php endif; ?></div></div>
 <div class="col-lg-6"><div class="card-x"><h6>Change password</h6><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password">
  <input type="password" class="form-control mb-2" name="current_password" placeholder="Current password" required><input type="password" class="form-control mb-2" name="new_password" placeholder="New password" required>
  <input type="password" class="form-control mb-3" name="confirm_password" placeholder="Confirm new password" required><button class="btn btn-grad">Update password</button></form></div></div>
</div><?php include __DIR__ . '/includes/footer.php';
