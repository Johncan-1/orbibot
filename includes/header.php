<?php
$u = user();
$unread = (int)val('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0', [$u['id']]);
$nav = [
  ['dashboard.php', 'fa-house', 'Dashboard'], ['bots.php', 'fa-robot', 'My Bots'], ['wallet.php', 'fa-wallet', 'Wallet'],
  ['earnings.php', 'fa-chart-line', 'Earnings'], ['referrals.php', 'fa-user-group', 'Referrals'], ['notifications.php', 'fa-bell', 'Notifications'],
  ['profile.php', 'fa-user-gear', 'Profile'], ['activity.php', 'fa-clock-rotate-left', 'Activity'],
];
$cur = basename($_SERVER['SCRIPT_NAME']);
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle ?? 'Dashboard') ?> · <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="<?= url('assets/css/style.css') ?>" rel="stylesheet"></head>
<body><div class="app-shell">
<aside class="sidebar d-none d-lg-flex">
  <div class="brand fs-4 mb-4 px-2"><i class="fa-solid fa-robot"></i> <?= APP_NAME ?></div>
  <?php foreach ($nav as [$nf, $ni, $nl]): ?><a href="<?= url($nf) ?>" class="<?= $cur === $nf ? 'active' : '' ?>"><i class="fa-solid <?= $ni ?> fa-fw"></i><?= $nl ?></a><?php endforeach; ?>
  <a href="<?= url('logout.php?t=' . csrf_token()) ?>" class="mt-auto"><i class="fa-solid fa-right-from-bracket fa-fw"></i>Logout</a>
</aside>
<div class="main-col">
<header class="topbar">
  <div><div class="brand d-lg-none"><i class="fa-solid fa-robot text-primary"></i> <?= APP_NAME ?></div>
  <div class="small text-muted">Hello, <b><?= e(explode(' ', $u['full_name'])[0]) ?></b> · ID <?= e($u['account_id']) ?></div></div>
  <a href="<?= url('notifications.php') ?>" class="position-relative text-decoration-none fs-4" style="color:var(--p2)">
    <i class="fa-solid fa-bell"></i>
    <span id="notifBadge" data-url="<?= url('ajax/notifications.php?action=count') ?>" class="badge rounded-pill bg-danger notif-dot <?= $unread ? '' : 'd-none' ?>"><?= $unread ?></span></a>
</header>
<main class="content">
<?= flash_render() ?>
<?php if (!$u['email_verified']): ?>
<div class="alert alert-warning small">Your account is not verified yet. Withdrawals are locked until you verify. <a href="<?= url('profile.php') ?>">Verify now</a></div>
<?php endif; ?>
