<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Italy Volleyball Trip') ?></title>
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="plain-body">
  <div class="flagbar" aria-hidden="true"><span></span><span></span><span></span></div>
  <main class="plain-card">
    <?php if ($msg = flash('success')): ?><p class="notice success"><?= e($msg) ?></p><?php endif; ?>
    <?php if ($msg = flash('error')): ?><p class="notice error"><?= e($msg) ?></p><?php endif; ?>
    <?= $content ?>
  </main>
</body>
</html>
