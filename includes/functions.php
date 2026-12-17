<?php
require_once __DIR__ . '/../config/config.php';
date_default_timezone_set(APP_TZ);
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
    session_name('orbibot_sess');
    session_start();
}

/* ---------- Database helpers (PDO, prepared statements only) ---------- */
function db(): PDO {
    static $pdo = null;
    if (!$pdo) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone='+08:00'",
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Database connection failed. Start MySQL in XAMPP and import database/orbibot.sql. (' . htmlspecialchars($e->getMessage()) . ')');
        }
    }
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function row(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { $v = q($sql, $p)->fetchColumn(); return $v === false ? null : $v; }

/* ---------- Output / routing ---------- */
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect(string $p): void { header('Location: ' . url($p)); exit; }
function client_ip(): string { return $_SERVER['REMOTE_ADDR'] ?? ''; }
function full_url(string $p): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($p);
}
function setting(string $k, $d = '') {
    static $c = null;
    if ($c === null) { $c = []; foreach (rows('SELECT setting_key, setting_value FROM system_settings') as $r) $c[$r['setting_key']] = $r['setting_value']; }
    return $c[$k] ?? $d;
}
function money($n): string { return setting('currency_symbol', '₱') . number_format((float)$n, 2); }
function fdate($d, bool $time = true): string { return $d ? date($time ? 'M j, Y g:i A' : 'M j, Y', strtotime($d)) : '—'; }
function status_badge(string $s): string {
    $m = ['Pending' => 'warning text-dark', 'Approved' => 'info text-dark', 'Rejected' => 'danger', 'Completed' => 'success',
          'Active' => 'success', 'Inactive' => 'secondary', 'Expired' => 'dark', 'Rewarded' => 'success', 'active' => 'success', 'suspended' => 'danger'];
    return '<span class="badge bg-' . ($m[$s] ?? 'secondary') . '">' . e($s) . '</span>';
}
function simulated_badge(): string { return '<span class="badge badge-sim">Simulated</span>'; }

/* ---------- Flash messages ---------- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flash_render(): string {
    $o = '';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) $o .= '<div class="alert alert-' . e($t) . ' alert-dismissible fade show" role="alert">' . $m . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    unset($_SESSION['flash']);
    return $o;
}

/* ---------- CSRF + one-time form nonces (duplicate submission guard) ---------- */
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_verify(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!hash_equals(csrf_token(), (string)$t)) { http_response_code(419); exit('Security token expired. Please go back, reload the page and try again.'); }
    }
}
function nonce_field(): string {
    $n = bin2hex(random_bytes(16));
    $_SESSION['nonces'] = array_slice(($_SESSION['nonces'] ?? []) + [$n => time()], -40, null, true);
    return '<input type="hidden" name="nonce" value="' . $n . '">';
}
function nonce_consume(): bool {
    $n = (string)($_POST['nonce'] ?? '');
    if ($n !== '' && isset($_SESSION['nonces'][$n])) { unset($_SESSION['nonces'][$n]); return true; }
    return false;
}

/* ---------- Auth ---------- */
function user(): ?array {
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $u = row("SELECT * FROM users WHERE id=? AND role='user'", [$_SESSION['uid']]);
            if ($u && $u['status'] !== 'active') { unset($_SESSION['uid']); $u = null; }
        }
    }
    return $u;
}
function require_user(): array { $u = user(); if (!$u) redirect('login.php'); csrf_verify(); return $u; }
function admin(): ?array {
    static $a = false;
    if ($a === false) {
        $a = null;
        if (!empty($_SESSION['admin_id'])) {
            $a = row("SELECT * FROM users WHERE id=? AND role<>'user'", [$_SESSION['admin_id']]);
            if ($a && $a['status'] !== 'active') { unset($_SESSION['admin_id']); $a = null; }
        }
    }
    return $a;
}
/** Role-based access. null = any staff; [] = superadmin only; ['finance'] = finance + superadmin. */
function require_admin(?array $roles = null): array {
    $a = admin();
    if (!$a) redirect('admin/login.php');
    if ($roles !== null && !in_array($a['role'], array_merge($roles, ['superadmin']), true)) {
        http_response_code(403);
        exit('<h3 style="font-family:sans-serif;padding:2rem">403 – your role (' . e($a['role']) . ') cannot access this page. <a href="' . url('admin/index.php') . '">Back</a></h3>');
    }
    csrf_verify();
    return $a;
}
function valid_password(string $p): bool { return strlen($p) >= 8 && preg_match('/[A-Za-z]/', $p) && preg_match('/\d/', $p); }
function log_activity(int $uid, string $action, string $details = ''): void {
    q('INSERT INTO user_activity (user_id, action, details, ip) VALUES (?,?,?,?)', [$uid, $action, mb_substr($details, 0, 255), client_ip()]);
}
function admin_log(int $aid, string $action, string $details = ''): void {
    q('INSERT INTO admin_logs (admin_id, action, details, ip) VALUES (?,?,?,?)', [$aid, $action, mb_substr($details, 0, 500), client_ip()]);
}
function notify(int $uid, string $title, string $msg, string $type = 'info'): void {
    q('INSERT INTO notifications (user_id, title, message, type) VALUES (?,?,?,?)', [$uid, $title, $msg, $type]);
}
function new_ref(string $prefix): string { return $prefix . '-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3))); }

/* ---------- Wallet ledger (all balance changes happen inside DB transactions) ---------- */
function ensure_wallet(int $uid): void { q('INSERT IGNORE INTO wallets (user_id) VALUES (?)', [$uid]); }
function wallet(int $uid): array { ensure_wallet($uid); return row('SELECT * FROM wallets WHERE user_id=?', [$uid]); }

/**
 * Post a ledger entry. Debits reduce the balance immediately for Pending/Approved/Completed (funds on hold);
 * credits only increase the balance when status is Completed. Throws RuntimeException on insufficient funds.
 */
function ledger_post(int $uid, string $type, string $dir, float $amount, string $status, string $desc, float $fee = 0.0, ?int $rel = null): array {
    $pdo = db(); $own = !$pdo->inTransaction();
    if ($own) $pdo->beginTransaction();
    try {
        ensure_wallet($uid);
        $w = row('SELECT * FROM wallets WHERE user_id=? FOR UPDATE', [$uid]);
        $bal = (float)$w['balance'];
        if ($dir === 'debit') { $delta = in_array($status, ['Pending', 'Approved', 'Completed'], true) ? -$amount : 0.0; }
        else { $delta = $status === 'Completed' ? $amount : 0.0; }
        if ($bal + $delta < -0.00001) throw new RuntimeException('Insufficient wallet balance.');
        $new = round($bal + $delta, 2);
        if ($delta != 0.0) q('UPDATE wallets SET balance=? WHERE user_id=?', [$new, $uid]);
        $ref = new_ref(strtoupper(substr($type, 0, 3)));
        q('INSERT INTO transactions (user_id, reference_no, type, direction, amount, fee, balance_after, status, description, related_id) VALUES (?,?,?,?,?,?,?,?,?,?)',
          [$uid, $ref, $type, $dir, $amount, $fee, $new, $status, $desc, $rel]);
        $id = (int)$pdo->lastInsertId();
        if ($own) $pdo->commit();
        return ['id' => $id, 'ref' => $ref, 'balance' => $new];
    } catch (Throwable $t) { if ($own && $pdo->inTransaction()) $pdo->rollBack(); throw $t; }
}

/* ---------- Simulated bot rewards (NOT real money; stored in demo_balance only) ---------- */
function accrue_demo(int $uid): float {
    $mins = max(1, (int)setting('demo_accrual_minutes', 60));
    $total = 0.0;
    foreach (rows("SELECT id FROM bot_activations WHERE user_id=? AND status='Active'", [$uid]) as $r) {
        $pdo = db(); $pdo->beginTransaction();
        try {
            $a = row("SELECT a.*, p.demo_daily_reward, p.name FROM bot_activations a JOIN bot_packages p ON p.id=a.package_id WHERE a.id=? AND a.status='Active' FOR UPDATE", [$r['id']]);
            if ($a) {
                $now = time(); $last = strtotime($a['last_accrual_at']);
                $end = $a['expires_at'] ? strtotime($a['expires_at']) : PHP_INT_MAX;
                $cycles = min(1440, (int)floor((min($now, $end) - $last) / ($mins * 60)));
                if ($cycles >= 1) {
                    $amt = round($cycles * ((float)$a['demo_daily_reward'] / (1440 / $mins)), 2);
                    $newLast = date('Y-m-d H:i:s', $last + $cycles * $mins * 60);
                    if ($amt > 0) {
                        q("INSERT INTO earnings (user_id, activation_id, source, amount, is_simulated, note) VALUES (?,?,'bot',?,1,?)", [$uid, $a['id'], $amt, 'Simulated reward – ' . $a['name']]);
                        ensure_wallet($uid);
                        q('UPDATE wallets SET demo_balance = demo_balance + ? WHERE user_id=?', [$amt, $uid]);
                        q('INSERT INTO bot_activity_log (activation_id, user_id, event, note) VALUES (?,?,?,?)', [$a['id'], $uid, 'reward', 'Simulated reward of ' . number_format($amt, 2) . ' credited']);
                        $total += $amt;
                    }
                    q('UPDATE bot_activations SET last_accrual_at=?, total_demo_earned = total_demo_earned + ? WHERE id=?', [$newLast, $amt, $a['id']]);
                }
                if ($a['expires_at'] && $now >= $end) {
                    q("UPDATE bot_activations SET status='Expired' WHERE id=?", [$a['id']]);
                    q('INSERT INTO bot_activity_log (activation_id, user_id, event, note) VALUES (?,?,?,?)', [$a['id'], $uid, 'expired', 'Bot reached its expiration date']);
                }
            }
            $pdo->commit();
        } catch (Throwable $t) { if ($pdo->inTransaction()) $pdo->rollBack(); }
    }
    return $total;
}

/* ---------- Account verification & referral reward (flat, single level, simulated) ---------- */
function make_verify_link(int $uid): string {
    $tok = bin2hex(random_bytes(20));
    q('UPDATE users SET verify_token_hash=? WHERE id=?', [hash('sha256', $tok), $uid]);
    return full_url('verify.php?t=' . $uid . '.' . $tok);
}
function mark_verified(int $uid): void {
    $pdo = db(); $pdo->beginTransaction();
    try {
        q('UPDATE users SET email_verified=1, verify_token_hash=NULL WHERE id=?', [$uid]);
        $ref = row("SELECT * FROM referrals WHERE referred_id=? AND status='Pending' FOR UPDATE", [$uid]);
        if ($ref) {
            $reward = (float)setting('referral_reward', 0);
            q("UPDATE referrals SET status='Rewarded', reward_amount=?, rewarded_at=NOW() WHERE id=?", [$reward, $ref['id']]);
            if ($reward > 0) {
                ensure_wallet((int)$ref['referrer_id']);
                q('UPDATE wallets SET demo_balance = demo_balance + ? WHERE user_id=?', [$reward, $ref['referrer_id']]);
                q("INSERT INTO earnings (user_id, source, amount, is_simulated, note) VALUES (?,'referral',?,1,?)", [$ref['referrer_id'], $reward, 'Simulated referral bonus']);
                notify((int)$ref['referrer_id'], 'Referral bonus', 'A friend you invited verified their account. A simulated bonus of ' . money($reward) . ' was added to your demo credits.', 'success');
            }
        }
        $pdo->commit();
    } catch (Throwable $t) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $t; }
}

/* ---------- Pagination ---------- */
function pager(int $total, int $per, int $page, array $params = []): string {
    $pages = max(1, (int)ceil($total / $per)); if ($pages <= 1) return '';
    $o = '<nav><ul class="pagination pagination-sm justify-content-center mt-3">';
    for ($i = 1; $i <= $pages; $i++) {
        $qs = http_build_query(array_merge($params, ['page' => $i]));
        $o .= '<li class="page-item' . ($i === $page ? ' active' : '') . '"><a class="page-link" href="?' . e($qs) . '">' . $i . '</a></li>';
    }
    return $o . '</ul></nav>';
}
function page_num(): int { return max(1, (int)($_GET['page'] ?? 1)); }

function robot_svg(int $size = 150): string {
    return '<svg class="robot" width="' . $size . '" height="' . $size . '" viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
<defs><linearGradient id="rg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#8ec5ff"/><stop offset="1" stop-color="#a78bfa"/></linearGradient></defs>
<line x1="100" y1="18" x2="100" y2="40" stroke="#fff" stroke-width="5" stroke-linecap="round"/><circle cx="100" cy="14" r="8" fill="#ffd166"/>
<rect x="38" y="40" width="124" height="90" rx="36" fill="url(#rg)" stroke="#fff" stroke-width="5"/>
<rect x="56" y="62" width="88" height="46" rx="22" fill="#1e1b4b"/>
<circle cx="80" cy="85" r="9" fill="#5eead4"/><circle cx="120" cy="85" r="9" fill="#5eead4"/>
<path d="M88 100q12 8 24 0" stroke="#5eead4" stroke-width="4" fill="none" stroke-linecap="round"/>
<rect x="60" y="136" width="80" height="44" rx="18" fill="url(#rg)" stroke="#fff" stroke-width="5"/>
<circle cx="100" cy="158" r="8" fill="#fff" opacity=".85"/>
<rect x="22" y="70" width="14" height="30" rx="7" fill="#fff"/><rect x="164" y="70" width="14" height="30" rx="7" fill="#fff"/></svg>';
}
