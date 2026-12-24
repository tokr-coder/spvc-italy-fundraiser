<section class="section">
  <div class="wrap">
    <h1>The Journey to Italy</h1>
    <?php if (!$journey['route']): ?>
      <p>The route will appear here once it is configured.</p>
    <?php else: ?>
      <p class="lede"><?= e($journey['route']['origin_label']) ?> to <?= e($journey['route']['destination_label']) ?> · <?= e(number_format((float) $journey['route']['total_km'])) ?> km placeholder distance.</p>
      <p><strong><?= e(number_format((float) $journey['sponsored_km'], 1)) ?> km</strong> sponsored · <?= e((string) $journey['progress']) ?>% of the route</p>
      <div class="meter" aria-hidden="true"><span style="width: <?= e((string) $journey['progress']) ?>%"></span></div>
      <svg class="journey-map" viewBox="0 0 1000 280" role="img" aria-label="Illustrated route from Grande Prairie to Pordenone">
        <path d="M60 200 C 220 40, 420 40, 520 140 S 820 250, 940 80" fill="none" stroke="#0f7a43" stroke-width="10" stroke-linecap="round"/>
        <circle cx="60" cy="200" r="12" fill="#c81e32"/>
        <circle cx="940" cy="80" r="12" fill="#c81e32"/>
        <text x="40" y="240" font-size="18">Grande Prairie</text>
        <text x="820" y="60" font-size="18">Pordenone</text>
        <?php foreach ($journey['segments'] as $i => $segment):
          $x = 140 + ($i * 200);
          $y = 90 + (($i % 2) * 50);
        ?>
          <g>
            <circle cx="<?= $x ?>" cy="<?= $y ?>" r="16" fill="<?= $segment['status'] === 'sponsored' ? '#0f7a43' : '#fff' ?>" stroke="#0f7a43" stroke-width="4"/>
            <text x="<?= $x ?>" y="<?= $y + 38 ?>" font-size="13" text-anchor="middle"><?= e($segment['title']) ?></text>
          </g>
        <?php endforeach; ?>
      </svg>
      <div class="cards">
        <?php foreach ($journey['segments'] as $segment): ?>
          <article class="card">
            <h2><?= e($segment['title']) ?></h2>
            <p><?= e($segment['start_km']) ?>–<?= e($segment['end_km']) ?> km</p>
            <p><?= nl2br(e(public_journey_text((string) $segment['description']))) ?></p>
            <?php if ($segment['status'] === 'sponsored'): ?>
              <p>Sponsored<?= !empty($segment['is_public']) ? ' by ' . e($segment['display_name']) : '' ?>.</p>
            <?php else: ?>
              <form class="stack" method="post" action="/checkout/journey-segment">
                <?= App\Csrf::field() ?>
                <input type="hidden" name="segment_id" value="<?= (int) $segment['id'] ?>">
                <label>Name <input name="display_name" required></label>
                <label>Email <input type="email" name="email" required></label>
                <label class="choice"><input type="checkbox" name="is_public" value="1"> Show my name publicly</label>
                <button class="btn" type="submit">Sponsor for <?= e(money((int) $segment['sponsorship_cents'])) ?></button>
              </form>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
      <article class="card">
        <h2>Contribute towards the distance</h2>
        <form class="stack" method="post" action="/checkout/journey-distance">
          <?= App\Csrf::field() ?>
          <label>Kilometres <input type="number" min="1" step="1" name="km" value="10" required></label>
          <p><?= e(money($kmPrice)) ?> per km</p>
          <label>Name <input name="display_name" required></label>
          <label>Email <input type="email" name="email" required></label>
          <label class="choice"><input type="checkbox" name="is_public" value="1"> Show my name publicly</label>
          <button class="btn btn-secondary" type="submit">Support this distance</button>
        </form>
      </article>
      <h2>Milestones</h2>
      <div class="cards">
        <?php foreach ($journey['milestones'] as $milestone): ?>
          <article class="card">
            <h3><?= e($milestone['title']) ?></h3>
            <p><?= e($milestone['km_mark']) ?> km · <?= !empty($milestone['unlocked']) ? 'Unlocked' : 'Locked' ?></p>
            <p><?= nl2br(e(public_journey_text((string) $milestone['description']))) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
      <h2>Stories and updates</h2>
      <?php if (!$journey['updates']): ?>
        <p>Trip photos, videos, and stories will appear here as milestones unlock.</p>
      <?php endif; ?>
      <div class="cards">
        <?php foreach ($journey['updates'] as $update): ?>
          <article class="card">
            <h3><?= e($update['title']) ?></h3>
            <p><?= nl2br(e($update['body'])) ?></p>
            <?php if ($update['media_url']): ?>
              <?php if ($update['media_type'] === 'video'): ?>
                <p><a href="<?= e($update['media_url']) ?>">Watch the update</a></p>
              <?php else: ?>
                <img src="<?= e($update['media_url']) ?>" alt="">
              <?php endif; ?>
            <?php else: ?>
              <img src="/assets/img/placeholder-update.svg" alt="Placeholder update image">
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
