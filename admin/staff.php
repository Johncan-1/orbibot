<?php
require_once __DIR__ . '/../includes/functions.php';
$adm = require_admin([]);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'create') {
        $email = strtolower(trim($_POST['email'] ?? '')); $role = $_POST['role'] ?? ''; $name = trim($_POST['full_name'] ?? ''); $pw = $_POST['password'] ?? '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['support', 'finance', 'superadmin'], true) || $name === '' || !valid_password($pw)) flash('danger', 'Check all fields (password: 8+ chars, letter and number).');
        elseif (val('SELECT id FROM users WHERE email=?', [$email])) flash('danger', 'Email already in use.');
        else {
            do { $code = strtoupper(substr(bin2hex(random_bytes(5)), 0, 8)); } while (val('SELECT id FROM users WHERE referral_code=?', [$code]));
            q('INSERT INTO users (account_id, full_name, email, password_hash, referral_code, role, email_verified) VALUES (?,?,?,?,?,?,1)', ['STF' . strtoupper(bin2hex(random_bytes(3))), $name, $email, password_hash($pw, PASSWORD_DEFAULT), $code, $role]);
            admin_log((int)$adm['id'], 'staff_created', "$email as $role"); flash('success', 'Staff account created.');
        }
    } elseif ($act === 'toggle') {
        $id = (int)($_POST['id'] ?? 0); $t = row("SELECT * FROM users WHERE id=? AND role<>'user'", [$id]);
        if (!$t || $id === (int)$adm['id']) flash('danger', 'You cannot change your own account.');
        else { $ns = $t['status'] === 'active' ? 'suspended' : 'active'; q('UPDATE users SET status=? WHERE id=?', [$ns, $id]); admin_log((int)$adm['id'], 'staff_' . $ns, $t['email']); flash('success', 'Updated.'); }
    } elseif ($act === 'password') {
        $new = $_POST['new_password'] ?? '';
        if (!password_verify($_POST['current_password'] ?? '', $adm['password_hash'])) flash('danger', 'Current password is incorrect.');
        elseif (!valid_password($new)) flash('danger', 'New password needs 8+ characters with a letter and a number.');
        else { q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $adm['id']]); admin_log((int)$adm['id'], 'admin_password_changed', ''); flash('success', 'Password changed.'); }
    }
    redirect('admin/staff.php');
}
$list = rows("SELECT * FROM users WHERE role<>'user' ORDER BY id");
$pageTitle = 'Staff accounts'; include __DIR__ . '/inc_header.php'; ?>
<div class="alert alert-info small">Roles: <b>superadmin</b> – everything · <b>finance</b> – deposits, withdrawals, transactions, reports, wallet adjustments · <b>support</b> – users, bot activations, referrals, logs, notifications.</div>
<div class="row g-3"><div class="col-lg-7"><div class="card-x"><table class="table small align-middle"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last login</th><th></th></tr></thead><tbody>
<?php foreach ($list as $s): ?><tr><td><?= e($s['full_name']) ?></td><td><?= e($s['email']) ?></td><td><?= e($s['role']) ?></td><td><?= status_badge($s['status']) ?></td><td><?= fdate($s['last_login']) ?></td><td><?php if ((int)$s['id'] !== (int)$adm['id']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><button name="action" value="toggle" class="btn btn-sm btn-outline-secondary" data-confirm="Change status?"><?= $s['status'] === 'active' ? 'Suspend' : 'Enable' ?></button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<div class="col-lg-5"><div class="card-x mb-3"><h6>Add staff</h6><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="create"><input class="form-control mb-2" name="full_name" placeholder="Full name" required><input type="email" class="form-control mb-2" name="email" placeholder="Email" required>
<select name="role" class="form-select mb-2"><option>support</option><option>finance</option><option>superadmin</option></select><input type="password" class="form-control mb-2" name="password" placeholder="Temporary password" required><button class="btn btn-grad">Create</button></form></div>
<div class="card-x"><h6>Change my password</h6><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password"><input type="password" class="form-control mb-2" name="current_password" placeholder="Current password" required><input type="password" class="form-control mb-2" name="new_password" placeholder="New password" required><button class="btn btn-grad">Update</button></form></div></div></div>
<?php include __DIR__ . '/inc_footer.php';
