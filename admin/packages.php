<?php
require_once __DIR__ . '/../includes/functions.php';
$adm = require_admin([]);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($act === 'save') {
        $f = [trim($_POST['name'] ?? ''), mb_substr(trim($_POST['description'] ?? ''), 0, 250), max(0, round((float)$_POST['price'], 2)), ((int)$_POST['duration_days']) ?: null,
              max(0, round((float)$_POST['demo_daily_reward'], 2)), preg_match('/^fa-[a-z0-9-]{2,30}$/', $_POST['icon'] ?? '') ? $_POST['icon'] : 'fa-robot', isset($_POST['is_active']) ? 1 : 0, (int)$_POST['sort_order']];
        if ($f[0] === '') flash('danger', 'Name is required.');
        elseif ($id) { q('UPDATE bot_packages SET name=?, description=?, price=?, duration_days=?, demo_daily_reward=?, icon=?, is_active=?, sort_order=? WHERE id=?', array_merge($f, [$id])); admin_log((int)$adm['id'], 'package_updated', $f[0]); flash('success', 'Package updated.'); }
        else { q('INSERT INTO bot_packages (name, description, price, duration_days, demo_daily_reward, icon, is_active, sort_order) VALUES (?,?,?,?,?,?,?,?)', $f); admin_log((int)$adm['id'], 'package_created', $f[0]); flash('success', 'Package created.'); }
    } elseif ($act === 'delete' && $id) {
        if (val('SELECT COUNT(*) FROM bot_activations WHERE package_id=?', [$id])) { q('UPDATE bot_packages SET is_active=0 WHERE id=?', [$id]); flash('warning', 'Package has activations, so it was deactivated instead of deleted.'); }
        else { q('DELETE FROM bot_packages WHERE id=?', [$id]); flash('success', 'Package deleted.'); }
        admin_log((int)$adm['id'], 'package_removed', '#' . $id);
    }
    redirect('admin/packages.php');
}
$edit = isset($_GET['edit']) ? row('SELECT * FROM bot_packages WHERE id=?', [(int)$_GET['edit']]) : null;
$list = rows('SELECT * FROM bot_packages ORDER BY sort_order, id');
$pageTitle = 'Bot packages'; include __DIR__ . '/inc_header.php'; ?>
<div class="row g-3"><div class="col-lg-4"><div class="card-x"><h6><?= $edit ? 'Edit package' : 'New package' ?></h6><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $edit['id'] ?? 0 ?>">
 <input class="form-control mb-2" name="name" placeholder="Name" value="<?= e($edit['name'] ?? '') ?>" required><input class="form-control mb-2" name="description" placeholder="Description" value="<?= e($edit['description'] ?? '') ?>">
 <div class="row g-2 mb-2"><div class="col-6"><label class="small">Price</label><input type="number" step="0.01" min="0" class="form-control" name="price" value="<?= e($edit['price'] ?? '0') ?>"></div><div class="col-6"><label class="small">Duration (days, 0 = none)</label><input type="number" min="0" class="form-control" name="duration_days" value="<?= e($edit['duration_days'] ?? '30') ?>"></div>
 <div class="col-6"><label class="small">Simulated reward / day</label><input type="number" step="0.01" min="0" class="form-control" name="demo_daily_reward" value="<?= e($edit['demo_daily_reward'] ?? '0') ?>"></div><div class="col-6"><label class="small">Sort order</label><input type="number" class="form-control" name="sort_order" value="<?= e($edit['sort_order'] ?? '0') ?>"></div></div>
 <input class="form-control mb-2" name="icon" placeholder="Font Awesome icon e.g. fa-robot" value="<?= e($edit['icon'] ?? 'fa-robot') ?>"><div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_active" id="ia" <?= !$edit || $edit['is_active'] ? 'checked' : '' ?>><label for="ia" class="form-check-label">Available to users</label></div>
 <button class="btn btn-grad">Save</button> <?php if ($edit) echo '<a href="packages.php" class="btn btn-light">Cancel</a>'; ?></form></div></div>
<div class="col-lg-8"><div class="card-x"><div class="table-responsive"><table class="table small align-middle"><thead><tr><th>Name</th><th>Price</th><th>Days</th><th>Sim. / day</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($list as $p): ?><tr><td><i class="fa-solid <?= e($p['icon']) ?>"></i> <?= e($p['name']) ?></td><td><?= money($p['price']) ?></td><td><?= $p['duration_days'] ?: '∞' ?></td><td><?= money($p['demo_daily_reward']) ?></td><td><?= $p['is_active'] ? status_badge('Active') : status_badge('Inactive') ?></td>
<td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= $p['id'] ?>">Edit</a> <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><button name="action" value="delete" class="btn btn-sm btn-outline-danger" data-confirm="Delete (or deactivate) this package?">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></div></div></div></div>
<?php include __DIR__ . '/inc_footer.php';
