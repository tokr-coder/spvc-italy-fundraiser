<?php $teamPhoto = asset('img/team-photo.jpg'); ?>
<section class="page-hero">
  <div class="wrap split">
    <div>
      <p class="kicker">SPVC U17 Yellow</p>
      <h1><?= e($page['title']) ?></h1>
      <p class="lede"><?= nl2br(e($page['body'])) ?></p>
      <ul class="reason-list">
        <li>Play volleyball internationally at the Cornacchia World Cup in Pordenone.</li>
        <li>Share a sporting and cultural experience in Venice, Verona, and Pordenone.</li>
        <li>Learn from travel, teamwork, and a new community.</li>
        <li>Bring the experience back to Grande Prairie.</li>
      </ul>
      <div class="btn-row">
        <a class="btn" href="/donate">Donate</a>
        <a class="btn btn-secondary" href="/italy">Discover Italy</a>
      </div>
    </div>
    <figure class="photo-frame">
      <img src="<?= e($teamPhoto) ?>" alt="SPVC U17 Yellow team photo">
      <figcaption>SPVC U17 Yellow</figcaption>
    </figure>
  </div>
</section>
