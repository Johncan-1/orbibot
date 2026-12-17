<?php
require_once __DIR__ . '/../includes/functions.php';
$adm = require_admin(['support']);
$page = page_num(); $per = 20; $cnt = (int)val('SELECT COUNT(*) FROM referrals');
$list = rows("SELECT r.*, a.full_name referrer, a.account_id raid, b.full_name referred, b.account_id bid FROM referrals r JOIN users a ON a.id=r.referrer_id JOIN users b ON b.id=r.referred_id ORDER BY r.id DESC LIMIT $per OFFSET " . (($page - 1) * $per));
$pageTitle = 'Referral records'; include __DIR__ . '/inc_header.php'; ?>
<div class="card-x"><div class="table-responsive"><table class="table small"><thead><tr><th>Referrer</th><th>Invited user</th><th>Status</th><th>Simulated bonus</th><th>Joined</th><th>Rewarded</th></tr></thead><tbody>
<?php foreach ($list as $r): ?><tr><td><?= e($r['referrer']) ?> <span class="text-muted"><?= e($r['raid']) ?></span></td><td><?= e($r['referred']) ?> <span class="text-muted"><?= e($r['bid']) ?></span></td><td><?= status_badge($r['status']) ?></td><td><?= $r['status'] === 'Rewarded' ? money($r['reward_amount']) : '—' ?></td><td><?= fdate($r['created_at']) ?></td><td><?= fdate($r['rewarded_at']) ?></td></tr><?php endforeach; ?></tbody></table></div><?= pager($cnt, $per, $page) ?></div>
<?php include __DIR__ . '/inc_footer.php';
