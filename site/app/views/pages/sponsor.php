<section class="page-hero">
  <div class="wrap">
    <p class="kicker">Support the trip</p>
    <h1><?= e($page['title']) ?></h1>
    <p class="lede"><?= nl2br(e($page['body'])) ?></p>
  </div>
</section>

<section class="band">
  <div class="wrap band-inner">
    <div class="cards">
      <article class="card">
        <p class="meta">Italian flag mosaic</p>
        <h2>Mosaic tile</h2>
        <p>Add a logo, photo, or message to the Italian flag keepsake.</p>
        <a class="btn" href="/mosaic">Choose a tile</a>
      </article>
      <article class="card">
        <p class="meta">Route to Italy</p>
        <h2>Journey sponsorship</h2>
        <p>Sponsor flights to Italy, or meals, travel, hotel, and tournament costs in Venice, Verona, or Pordenone.</p>
        <a class="btn btn-secondary" href="/journey">View the journey</a>
      </article>
      <article class="card">
        <p class="meta">Trip fund</p>
        <h2>Direct donation</h2>
        <p>Give any amount toward the trip fund.</p>
        <a class="btn" href="/donate">Donate</a>
      </article>
    </div>
    <article class="card">
      <h2>Larger sponsorships</h2>
      <p>For presenting sponsorships or in-kind support, use the <a href="/contact">contact form</a>. Recognition can include a public name, message, logo, and website link when approved.</p>
    </article>
  </div>
</section>

<?php
  $showSponsorLink = false;
  require APP_ROOT . '/views/partials/sponsor-carousels.php';
?>

<section class="band" id="all-sponsors">
  <div class="wrap band-inner">
    <h2>All sponsors</h2>
    <?php if ($sponsors): ?>
      <ul class="all-sponsors-grid">
        <?php foreach ($sponsors as $sponsor): ?>
          <li>
            <?php if (!empty($sponsor['logo_path'])): ?>
              <img class="sponsor-logo" src="/<?= e(ltrim((string) $sponsor['logo_path'], '/')) ?>" alt="<?= e($sponsor['display_name']) ?> logo">
            <?php endif; ?>
            <?php if (!empty($sponsor['website_url'])): ?>
              <a href="<?= e($sponsor['website_url']) ?>" rel="noopener"><?= e($sponsor['display_name']) ?></a>
            <?php else: ?>
              <span><?= e($sponsor['display_name']) ?></span>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="empty-state">Approved public sponsors will be listed here.</p>
    <?php endif; ?>
  </div>
</section>
