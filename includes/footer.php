</main></div></div>
<nav class="bottom-nav d-lg-none">
  <?php foreach ([['dashboard.php','fa-house','Home'],['bots.php','fa-robot','Bots'],['wallet.php','fa-wallet','Wallet'],['earnings.php','fa-chart-line','Earnings']] as [$nf,$ni,$nl]): ?>
  <a href="<?= url($nf) ?>" class="<?= $cur === $nf ? 'active' : '' ?>"><i class="fa-solid <?= $ni ?>"></i><?= $nl ?></a><?php endforeach; ?>
  <button data-bs-toggle="offcanvas" data-bs-target="#moreMenu"><i class="fa-solid fa-bars"></i>More</button>
</nav>
<div class="offcanvas offcanvas-bottom rounded-top-4" id="moreMenu" style="height:auto"><div class="offcanvas-body">
  <div class="list-group list-group-flush">
    <a class="list-group-item" href="<?= url('referrals.php') ?>"><i class="fa-solid fa-user-group fa-fw me-2"></i>Referrals</a>
    <a class="list-group-item" href="<?= url('notifications.php') ?>"><i class="fa-solid fa-bell fa-fw me-2"></i>Notifications</a>
    <a class="list-group-item" href="<?= url('profile.php') ?>"><i class="fa-solid fa-user-gear fa-fw me-2"></i>Profile &amp; security</a>
    <a class="list-group-item" href="<?= url('activity.php') ?>"><i class="fa-solid fa-clock-rotate-left fa-fw me-2"></i>Account activity</a>
    <a class="list-group-item text-danger" href="<?= url('logout.php?t=' . csrf_token()) ?>"><i class="fa-solid fa-right-from-bracket fa-fw me-2"></i>Logout</a>
  </div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($useChart)): ?><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script><?php endif; ?>
<script src="<?= url('assets/js/app.js') ?>"></script><?= $pageScript ?? '' ?></body></html>
