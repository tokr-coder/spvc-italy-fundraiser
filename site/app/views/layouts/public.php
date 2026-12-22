<?php
$fund = $fund ?? (installed() ? (new App\Services\FundraisingService())->summary() : null);
$siteName = setting('site_name', config('app.name', 'Italy Volleyball Trip'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(($title ?? $siteName) . ' · ' . $siteName) ?></title>
  <meta name="description" content="Fundraising for a youth volleyball team travelling from Grande Prairie to Pordenone, Italy.">
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
  <a class="skip" href="#main">Skip to content</a>
  <div class="flagbar" aria-hidden="true"><span></span><span></span><span></span></div>
  <header class="site-header">
    <div class="wrap header-inner">
      <a class="brand" href="/">
        <span class="brand-mark">GP → PN</span>
        <span>
          <strong><?= e($siteName) ?></strong>
          <small>Grande Prairie to Pordenone</small>
        </span>
      </a>
      <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">Menu</button>
      <nav id="site-nav" class="site-nav">
        <a href="/journey">Journey</a>
        <a href="/mosaic">Flag mosaic</a>
        <a href="/team">Team</a>
        <a href="/why">Why Italy</a>
        <a href="/italy">Discover Italy</a>
        <a href="/sponsor">Sponsor</a>
        <a href="/contact">Contact</a>
        <a class="btn btn-small" href="/donate">Donate</a>
      </nav>
    </div>
  </header>
  <?php if ($fund): ?>
    <div class="progress-strip">
      <div class="wrap progress-strip-inner">
        <span><?= e(money((int) $fund['raised_cents'])) ?> raised</span>
        <div class="meter" role="progressbar" aria-valuenow="<?= e((string) $fund['percent']) ?>" aria-valuemin="0" aria-valuemax="100">
          <span style="width: <?= e((string) $fund['percent']) ?>%"></span>
        </div>
        <span><?= e((string) $fund['percent']) ?>% of <?= e(money((int) $fund['goal_cents'])) ?></span>
      </div>
    </div>
  <?php endif; ?>
  <main id="main">
    <?php if ($msg = flash('success')): ?><div class="wrap"><p class="notice success"><?= e($msg) ?></p></div><?php endif; ?>
    <?php if ($msg = flash('error')): ?><div class="wrap"><p class="notice error"><?= e($msg) ?></p></div><?php endif; ?>
    <?= $content ?>
  </main>
  <footer class="site-footer">
    <div class="wrap footer-grid">
      <div>
        <strong><?= e($siteName) ?></strong>
        <p>A community fundraiser for a youth volleyball trip from Grande Prairie, Alberta to Pordenone, Italy.</p>
      </div>
      <div>
        <a href="/mosaic">Sponsor a mosaic tile</a>
        <a href="/journey">Sponsor the journey</a>
        <a href="/admin/login">Administrator</a>
      </div>
    </div>
  </footer>
  <script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
