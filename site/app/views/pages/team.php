<section class="section">
  <div class="wrap">
    <h1><?= e($page['title']) ?></h1>
    <p class="lede"><?= nl2br(e($page['body'])) ?></p>
    <h2>Players</h2>
    <div class="cards">
      <?php foreach ($players as $player): ?>
        <article class="card">
          <img src="/<?= e(ltrim((string) $player['photo_path'], '/')) ?>" alt="Placeholder photo for <?= e($player['display_name']) ?>">
          <h3><?= e($player['display_name']) ?><?= $player['jersey_number'] ? ' · #' . e($player['jersey_number']) : '' ?></h3>
          <p><?= nl2br(e($player['bio'])) ?></p>
          <?php if ($player['fundraising_message']): ?><p><em><?= e($player['fundraising_message']) ?></em></p><?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
    <h2>Coaches and staff</h2>
    <div class="cards">
      <?php foreach ($staff as $member): ?>
        <article class="card">
          <img src="/<?= e(ltrim((string) $member['photo_path'], '/')) ?>" alt="Placeholder photo for <?= e($member['display_name']) ?>">
          <h3><?= e($member['display_name']) ?></h3>
          <p><?= nl2br(e($member['bio'])) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
    <article class="card">
      <h2>Team achievements</h2>
      <p>Achievement notes will be added here from administration. No results have been invented for this placeholder page.</p>
    </article>
  </div>
</section>
