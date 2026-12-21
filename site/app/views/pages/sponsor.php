<section class="section">
  <div class="wrap">
    <h1><?= e($page['title']) ?></h1>
    <p class="lede"><?= nl2br(e($page['body'])) ?></p>
    <div class="cards">
      <article class="card"><h2>Mosaic tile</h2><p>Add a logo, photo, or message to the Italian flag keepsake.</p><a class="btn" href="/mosaic">Choose a tile</a></article>
      <article class="card"><h2>Journey segment</h2><p>Sponsor a named stretch of the route to Italy.</p><a class="btn btn-secondary" href="/journey">View segments</a></article>
      <article class="card"><h2>Direct donation</h2><p>Give any amount toward the trip fund.</p><a class="btn" href="/donate">Donate</a></article>
    </div>
    <article class="card">
      <h2>Larger sponsorships</h2>
      <p>For presenting sponsorships or in-kind support, use the <a href="/contact">contact form</a>. Recognition can include a public name, message, logo, and website link when approved.</p>
    </article>
    <h2>Public sponsors</h2>
    <div class="cards">
      <?php foreach ($sponsors as $sponsor): ?>
        <article class="card">
          <h3><?= e($sponsor['display_name']) ?></h3>
          <p><?= e($sponsor['recognition_blurb']) ?></p>
          <?php if ($sponsor['website_url']): ?><a href="<?= e($sponsor['website_url']) ?>" rel="noopener">Visit website</a><?php endif; ?>
        </article>
      <?php endforeach; ?>
      <?php if (!$sponsors): ?><p>Approved public sponsors will be listed here.</p><?php endif; ?>
    </div>
  </div>
</section>
