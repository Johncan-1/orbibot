<?php
require_once __DIR__ . '/../includes/functions.php';
$adm = require_admin(['support']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!nonce_consume()) { flash('warning', 'Duplicate submission ignored.'); redirect('admin/notifications.php'); }
    $title = mb_substr(trim($_POST['title'] ?? ''), 0, 120); $msg = mb_substr(trim($_POST['message'] ?? ''), 0, 500);
    $type = in_array($_POST['type'] ?? '', ['info', 'success', 'warning', 'danger'], true) ? $_POST['type'] : 'info'; $to = trim($_POST['email'] ?? '');
    if ($title === '' || $msg === '') flash('danger', 'Title and message are required.');
    elseif ($to === '') { $n = q("INSERT INTO notifications (user_id, title, message, type) SELECT id, ?, ?, ? FROM users WHERE role='user' AND status='active'", [$title, $msg, $type])->rowCount(); admin_log((int)$adm['id'], 'broadcast', $title); flash('success', "Sent to $n users."); }
    else { $t = row("SELECT id FROM users WHERE email=? AND role='user'", [strtolower($to)]); if ($t) { notify((int)$t['id'], $title, $msg, $type); admin_log((int)$adm['id'], 'notification', $to . ': ' . $title); flash('success', 'Sent.'); } else flash('danger', 'No user with that email.'); }
    redirect('admin/notifications.php');
}
$recent = rows('SELECT n.*, u.email FROM notifications n JOIN users u ON u.id=n.user_id ORDER BY n.id DESC LIMIT 20');
$pageTitle = 'Notifications'; include __DIR__ . '/inc_header.php'; ?>
<div class="row g-3"><div class="col-lg-5"><div class="card-x"><h6>Send notification</h6><form method="post"><?= csrf_field() . nonce_field() ?>
<input class="form-control mb-2" name="email" placeholder="User email (leave blank to send to ALL active users)"><input class="form-control mb-2" name="title" placeholder="Title" required>
<textarea class="form-control mb-2" name="message" rows="3" placeholder="Message" required></textarea><select name="type" class="form-select mb-3"><option>info</option><option>success</option><option>warning</option><option>danger</option></select><button class="btn btn-grad" data-confirm="Send this notification?">Send</button></form></div></div>
<div class="col-lg-7"><div class="card-x"><h6>Recent</h6><?php foreach ($recent as $n): ?><div class="small py-1 border-bottom"><b><?= e($n['title']) ?></b> → <?= e($n['email']) ?> <span class="text-muted float-end"><?= fdate($n['created_at']) ?></span><br><?= e($n['message']) ?></div><?php endforeach; ?></div></div></div>
<?php include __DIR__ . '/inc_footer.php';
