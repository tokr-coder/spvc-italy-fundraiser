<section class="hero">
  <div class="wrap hero-grid">
    <div>
      <p class="lede">Youth volleyball · Grande Prairie, Alberta</p>
      <h1><?= e($page['title']) ?></h1>
      <p class="lede"><?= nl2br(e($page['body'])) ?></p>
      <div class="btn-row">
        <a class="btn" href="/mosaic">Build the Italian flag</a>
        <a class="btn btn-secondary" href="/journey">Follow the journey</a>
        <a class="btn" href="/donate">Donate</a>
      </div>
    </div>
    <div class="placeholder">
      <img src="/assets/img/placeholder-hero.svg" alt="Placeholder team photograph">
    </div>
  </div>
</section>
<section class="section">
  <div class="wrap cards">
    <article class="card">
      <h2>Journey to Italy</h2>
      <p>Sponsor a segment of the route from Grande Prairie to Pordenone. <?= e(number_format((float) ($journey['sponsored_km'] ?? 0), 0)) ?> km currently supported.</p>
      <a href="/journey">Open the route</a>
    </article>
    <article class="card">
      <h2>Italian flag mosaic</h2>
      <p>Add a photo, selfie, logo, or short message. Tiles appear on the public flag only after review.</p>
      <a href="/mosaic">Choose a tile</a>
    </article>
    <article class="card">
      <h2>Why sponsor</h2>
      <p>Families, friends, and local businesses can help send the team abroad and be recognized on the site.</p>
      <a href="/sponsor">See sponsorship options</a>
    </article>
  </div>
  <div class="wrap">
    <h2>Recent updates</h2>
    <div class="cards">
      <?php foreach ($announcements as $item): ?>
        <article class="card">
          <h3><?= e($item['title']) ?></h3>
          <p><?= nl2br(e($item['body'])) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
