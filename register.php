<?php
require_once __DIR__ . '/includes/functions.php';
if (user()) redirect('dashboard.php');
$err = []; $in = ['full_name' => '', 'email' => '', 'phone' => '', 'ref' => strtoupper(trim($_GET['ref'] ?? ''))];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $in = ['full_name' => trim($_POST['full_name'] ?? ''), 'email' => strtolower(trim($_POST['email'] ?? '')), 'phone' => trim($_POST['phone'] ?? ''), 'ref' => strtoupper(trim($_POST['ref'] ?? ''))];
    $pw = $_POST['password'] ?? '';
    if (mb_strlen($in['full_name']) < 2 || mb_strlen($in['full_name']) > 100) $err[] = 'Enter your full name.';
    if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email address.';
    if ($in['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $in['phone'])) $err[] = 'Phone number format is invalid.';
    if (!valid_password($pw)) $err[] = 'Password must be 8+ characters with at least one letter and one number.';
    if ($pw !== ($_POST['confirm'] ?? '')) $err[] = 'Passwords do not match.';
    if (empty($_POST['terms'])) $err[] = 'You must accept the terms and risk disclosure.';
    if (!$err && val('SELECT id FROM users WHERE email=?', [$in['email']])) $err[] = 'That email is already registered.';
    $referrer = null;
    if (!$err && $in['ref'] !== '') { $referrer = row("SELECT id FROM users WHERE referral_code=? AND role='user'", [$in['ref']]); if (!$referrer) $err[] = 'Referral code not found.'; }
    if (!$err) {
        $pdo = db(); $pdo->beginTransaction();
        try {
            do { $code = strtoupper(substr(bin2hex(random_bytes(5)), 0, 8)); } while (val('SELECT id FROM users WHERE referral_code=?', [$code]));
            q('INSERT INTO users (full_name,email,phone,password_hash,referral_code,referred_by) VALUES (?,?,?,?,?,?)',
              [$in['full_name'], $in['email'], $in['phone'] ?: null, password_hash($pw, PASSWORD_DEFAULT), $code, $referrer['id'] ?? null]);
            $uid = (int)$pdo->lastInsertId();
            q('UPDATE users SET account_id=? WHERE id=?', ['OB' . str_pad((string)$uid, 6, '0', STR_PAD_LEFT), $uid]);
            ensure_wallet($uid);
            if ($referrer) q('INSERT INTO referrals (referrer_id, referred_id) VALUES (?,?)', [$referrer['id'], $uid]);
            $link = make_verify_link($uid);
            notify($uid, 'Welcome to ' . APP_NAME, 'Your account was created. Verify it to unlock withdrawals.', 'success');
            log_activity($uid, 'register', 'Account created');
            $pdo->commit();
            // Email is not configured on XAMPP by default, so in demo mode the link is shown on screen.
            $msg = 'Account created! Please verify your account.';
            if (setting('show_demo_links') === '1') $msg .= ' <a href="' . e($link) . '">Click here to verify (demo mode)</a>.';
            flash('success', $msg);
            redirect('login.php');
        } catch (Throwable $t) { if ($pdo->inTransaction()) $pdo->rollBack(); $err[] = 'Could not create the account. Please try again.'; }
    }
}
$pageTitle = 'Create your account'; include __DIR__ . '/includes/auth_header.php'; ?>
<?php if ($err): ?><div class="alert alert-danger small"><ul class="mb-0 ps-3"><?php foreach ($err as $x) echo '<li>' . e($x) . '</li>'; ?></ul></div><?php endif; ?>
<form method="post" novalidate><?= csrf_field() ?>
  <div class="mb-2"><label class="form-label small">Full name</label><input class="form-control" name="full_name" value="<?= e($in['full_name']) ?>" required></div>
  <div class="mb-2"><label class="form-label small">Email</label><input type="email" class="form-control" name="email" value="<?= e($in['email']) ?>" required></div>
  <div class="mb-2"><label class="form-label small">Phone (optional)</label><input class="form-control" name="phone" value="<?= e($in['phone']) ?>"></div>
  <div class="row g-2 mb-2"><div class="col-6"><label class="form-label small">Password</label><input type="password" class="form-control" name="password" required></div>
  <div class="col-6"><label class="form-label small">Confirm</label><input type="password" class="form-control" name="confirm" required></div></div>
  <div class="mb-2"><label class="form-label small">Referral code (optional)</label><input class="form-control" name="ref" value="<?= e($in['ref']) ?>"></div>
  <div class="form-check small mb-3"><input class="form-check-input" type="checkbox" name="terms" id="t"><label for="t" class="form-check-label">I understand bot rewards are <b>simulated</b>, nothing is guaranteed, and withdrawals need admin approval and carry a fee.</label></div>
  <button class="btn btn-grad w-100" type="submit">Create account</button>
</form>
<p class="text-center small mt-3 mb-0">Already registered? <a href="<?= url('login.php') ?>">Log in</a></p>
<?php include __DIR__ . '/includes/auth_footer.php';
