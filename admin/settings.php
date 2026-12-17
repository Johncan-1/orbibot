<?php
require_once __DIR__ . '/../includes/functions.php';
$adm = require_admin([]);
$fields = ['currency_symbol' => 'Currency symbol', 'min_deposit' => 'Minimum deposit', 'min_withdrawal' => 'Minimum withdrawal', 'withdrawal_fee_percent' => 'Withdrawal fee (%)',
           'referral_reward' => 'Referral bonus (flat, simulated)', 'demo_accrual_minutes' => 'Simulated reward interval (minutes; use 1 for quick demos)'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $save = [];
    foreach ($fields as $k => $_) $save[$k] = trim($_POST[$k] ?? '');
    foreach (['min_deposit', 'min_withdrawal', 'withdrawal_fee_percent', 'referral_reward'] as $k) if (!is_numeric($save[$k]) || $save[$k] < 0) { flash('danger', 'Numeric settings must be zero or more.'); redirect('admin/settings.php'); }
    if ((float)$save['withdrawal_fee_percent'] > 50) { flash('danger', 'Fee cannot exceed 50%.'); redirect('admin/settings.php'); }
    if (!ctype_digit($save['demo_accrual_minutes']) || (int)$save['demo_accrual_minutes'] < 1) { flash('danger', 'Interval must be a whole number of minutes.'); redirect('admin/settings.php'); }
    $save['show_demo_links'] = isset($_POST['show_demo_links']) ? '1' : '0';
    $save['deposit_instructions'] = mb_substr(trim($_POST['deposit_instructions'] ?? ''), 0, 1000); $save['withdrawal_rules'] = mb_substr(trim($_POST['withdrawal_rules'] ?? ''), 0, 1000);
    foreach ($save as $k => $v) q('INSERT INTO system_settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)', [$k, $v]);
    admin_log((int)$adm['id'], 'settings_updated', implode(',', array_keys($save))); flash('success', 'Settings saved.'); redirect('admin/settings.php');
}
$pageTitle = 'System settings'; include __DIR__ . '/inc_header.php'; ?>
<div class="card-x" style="max-width:720px"><form method="post"><?= csrf_field() ?>
<?php foreach ($fields as $k => $l): ?><div class="mb-2"><label class="form-label small"><?= e($l) ?></label><input class="form-control" name="<?= $k ?>" value="<?= e(setting($k)) ?>" required></div><?php endforeach; ?>
<div class="mb-2"><label class="form-label small">Deposit instructions (shown to users)</label><textarea class="form-control" name="deposit_instructions" rows="3"><?= e(setting('deposit_instructions')) ?></textarea></div>
<div class="mb-2"><label class="form-label small">Withdrawal rules (shown to users)</label><textarea class="form-control" name="withdrawal_rules" rows="3"><?= e(setting('withdrawal_rules')) ?></textarea></div>
<div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="show_demo_links" id="sd" <?= setting('show_demo_links') === '1' ? 'checked' : '' ?>><label class="form-check-label small" for="sd">Demo mode: show verification / reset links on screen (turn OFF in production and configure email)</label></div>
<button class="btn btn-grad">Save settings</button></form></div>
<?php include __DIR__ . '/inc_footer.php';
