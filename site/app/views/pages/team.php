<?php $teamPhoto = asset('img/team-photo.jpg'); ?>
<section class="page-hero">
  <div class="wrap split">
    <div>
      <p class="kicker">SPVC U17 Yellow</p>
      <h1><?= e($page['title']) ?></h1>
      <p class="lede"><?= nl2br(e($page['body'])) ?></p>
    </div>
    <figure class="photo-frame">
      <img src="<?= e($teamPhoto) ?>" alt="SPVC U17 Yellow team photo">
      <figcaption>SPVC U17 Yellow</figcaption>
    </figure>
  </div>
</section>

<section class="band">
  <div class="wrap band-inner">
    <h2>Players</h2>
    <?php if ($players): ?>
      <div class="cards">
        <?php foreach ($players as $player): ?>
          <article class="card team-card">
            <img src="/<?= e(ltrim((string) $player['photo_path'], '/')) ?>" alt="<?= e($player['display_name']) ?>">
            <h3><?= e($player['display_name']) ?><?= $player['jersey_number'] ? ' · #' . e($player['jersey_number']) : '' ?></h3>
            <p><?= nl2br(e($player['bio'])) ?></p>
            <?php if ($player['fundraising_message']): ?><p><em><?= e($player['fundraising_message']) ?></em></p><?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <article class="card empty-state">
        <h3>Player profiles coming soon</h3>
        <p>Names, photos, and short profiles will appear here once they are ready to share. No roster has been invented for this page.</p>
      </article>
    <?php endif; ?>

    <h2>Coaches and staff</h2>
    <?php if ($staff): ?>
      <div class="cards">
        <?php foreach ($staff as $member): ?>
          <article class="card team-card">
            <img src="/<?= e(ltrim((string) $member['photo_path'], '/')) ?>" alt="<?= e($member['display_name']) ?>">
            <h3><?= e($member['display_name']) ?></h3>
            <p><?= nl2br(e($member['bio'])) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <article class="card empty-state">
        <h3>Coach and staff profiles coming soon</h3>
        <p>Coach and staff details will be added when they are ready for the public site.</p>
      </article>
    <?php endif; ?>
  </div>
</section>
