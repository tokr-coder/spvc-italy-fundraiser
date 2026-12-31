<?php $admin = App\Auth::user(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(($title ?? 'Admin') . ' · Administration') ?></title>
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin-body">
  <div class="flagbar" aria-hidden="true"><span></span><span></span><span></span></div>
  <div class="admin-shell">
    <aside class="admin-nav">
      <a class="brand" href="/admin">Admin</a>
      <a href="/admin">Dashboard</a>
      <a href="/admin/moderation">Moderation</a>
      <a href="/admin/payments">Payments</a>
      <a href="/admin/mosaic">Mosaic</a>
      <a href="/admin/journey">Journey updates</a>
      <a href="/admin/team">Team</a>
      <a href="/admin/content">Content</a>
      <a href="/admin/announcements">Announcements</a>
      <a href="/admin/sponsors">Sponsors</a>
      <a href="/admin/messages">Messages</a>
      <a href="/admin/settings">Settings</a>
      <a href="/admin/export">Export mosaic</a>
      <a href="/" >View site</a>
      <form method="post" action="/admin/logout"><?= App\Csrf::field() ?><button class="linkish" type="submit">Sign out <?= e($admin['name'] ?? '') ?></button></form>
    </aside>
    <div class="admin-main">
      <?php if ($msg = flash('success')): ?><p class="notice success"><?= e($msg) ?></p><?php endif; ?>
      <?php if ($msg = flash('error')): ?><p class="notice error"><?= e($msg) ?></p><?php endif; ?>
      <?= $content ?>
    </div>
  </div>
</body>
</html>
