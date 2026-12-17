<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle ?? 'Welcome') ?> · <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="<?= url('assets/css/style.css') ?>" rel="stylesheet"></head>
<body class="auth-body"><div class="auth-card">
<div class="text-center mb-3"><?= robot_svg(90) ?><h3 class="brand mt-1"><i class="fa-solid fa-robot"></i> <?= APP_NAME ?></h3><p class="text-muted mb-0 small"><?= e($pageTitle ?? '') ?></p></div>
<?= flash_render() ?>
