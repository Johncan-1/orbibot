<?php
$adm = admin();
$nav = [
  ['index.php', 'fa-gauge', 'Dashboard', null],
  ['users.php', 'fa-users', 'Users', ['support', 'finance']],
  ['packages.php', 'fa-robot', 'Bot packages', []],
  ['activations.php', 'fa-power-off', 'Bot activations', ['support']],
  ['deposits.php', 'fa-arrow-down', 'Deposit requests', ['finance']],
  ['withdrawals.php', 'fa-arrow-up', 'Withdrawal requests', ['finance']],
  ['transactions.php', 'fa-receipt', 'Transactions', ['finance']],
  ['referrals.php', 'fa-user-group', 'Referrals', ['support']],
  ['activity.php', 'fa-clock-rotate-left', 'Activity & logs', ['support']],
  ['notifications.php', 'fa-bell', 'Notifications', ['support']],
  ['reports.php', 'fa-file-lines', 'Reports', ['finance']],
  ['staff.php', 'fa-user-shield', 'Staff accounts', []],
  ['settings.php', 'fa-gear', 'System settings', []],
];
$cur = basename($_SERVER['SCRIPT_NAME']);
$allowed = fn($roles) => $roles === null || $adm['role'] === 'superadmin' || in_array($adm['role'], $roles, true);
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle ?? 'Admin') ?> · <?= APP_NAME ?> Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="<?= url('assets/css/style.css') ?>" rel="stylesheet"></head>
<body><div class="app-shell">
<aside class="sidebar admin-side d-none d-lg-flex" style="overflow-y:auto">
  <div class="brand fs-5 mb-1 px-2"><i class="fa-solid fa-robot"></i> <?= APP_NAME ?> Admin</div>
  <div class="small px-2 mb-3 text-white-50"><?= e($adm['full_name']) ?> · <?= e($adm['role']) ?></div>
  <?php foreach ($nav as [$nf, $ni, $nl, $nr]) if ($allowed($nr)): ?><a href="<?= url('admin/' . $nf) ?>" class="<?= $cur === $nf ? 'active' : '' ?>"><i class="fa-solid <?= $ni ?> fa-fw"></i><?= $nl ?></a><?php endif; ?>
  <a href="<?= url('admin/logout.php?t=' . csrf_token()) ?>" class="mt-auto"><i class="fa-solid fa-right-from-bracket fa-fw"></i>Logout</a>
</aside>
<div class="main-col">
<header class="topbar d-lg-none"><b class="brand"><i class="fa-solid fa-robot text-primary"></i> Admin</b>
  <div class="dropdown"><button class="btn btn-sm btn-grad" data-bs-toggle="dropdown"><i class="fa-solid fa-bars"></i></button><ul class="dropdown-menu dropdown-menu-end">
  <?php foreach ($nav as [$nf, $ni, $nl, $nr]) if ($allowed($nr)) echo '<li><a class="dropdown-item" href="' . url('admin/' . $nf) . '">' . $nl . '</a></li>'; ?>
  <li><a class="dropdown-item text-danger" href="<?= url('admin/logout.php?t=' . csrf_token()) ?>">Logout</a></li></ul></div></header>
<main class="content pt-3" style="max-width:1300px"><h4 class="mb-3"><?= e($pageTitle ?? '') ?></h4><?= flash_render() ?>
