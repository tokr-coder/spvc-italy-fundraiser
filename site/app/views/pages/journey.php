<section class="page-hero">
  <div class="wrap">
    <p class="kicker">SPVC U17 Yellow · 22–30 March 2027</p>
    <h1>The Journey to Italy</h1>
    <p class="lede">Sponsor a named part of the trip. The journey goal is <?= e(money((int) $board['journey_goal_cents'])) ?>, split evenly across getting there, Venice, Verona, and Pordenone.</p>
  </div>
</section>

<section class="band journey-blurb">
  <div class="wrap band-inner journey-stop-grid">
    <?php foreach ($board['stops'] as $stop): ?>
      <article class="journey-card<?= !empty($stop['complete']) ? ' is-complete' : '' ?>" id="<?= e($stop['id']) ?>">
        <?php if (!empty($stop['image'])): ?>
          <div class="dest-art journey-art" style="background-image: url('<?= e(asset($stop['image'])) ?>')" role="img" aria-label="Illustrated <?= e($stop['title']) ?>"></div>
        <?php endif; ?>
        <div class="journey-copy">
          <p class="kicker"><?= e($stop['kicker']) ?></p>
          <h2><?= e($stop['title']) ?></h2>
          <p><?= e($stop['body']) ?></p>
          <?php if (!empty($stop['possible'])): ?>
            <p class="possible"><?= e($stop['possible']) ?></p>
          <?php endif; ?>

          <div class="journey-stop-progress">
            <div class="journey-stop-progress-copy">
              <strong><?= e(money((int) $stop['raised_cents'])) ?></strong>
              <span>of <?= e(money((int) $stop['goal_cents'])) ?></span>
            </div>
            <div class="meter" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= e((string) $stop['percent']) ?>" aria-label="<?= e($stop['title']) ?> progress">
              <span style="width: <?= e((string) $stop['percent']) ?>%"></span>
            </div>
            <?php if (!empty($stop['complete'])): ?>
              <p class="journey-complete">This stop is fully sponsored. Thank you.</p>
            <?php endif; ?>
          </div>

          <div class="journey-item-grid">
            <?php foreach ($stop['items'] as $item): ?>
              <button
                class="journey-item-btn<?= !empty($item['complete']) ? ' is-complete' : '' ?>"
                type="button"
                data-blurb="<?= e($stop['id']) ?>"
                data-aspect="<?= e($item['key']) ?>"
                data-label="<?= e($stop['title'] . ' · ' . $item['label']) ?>"
                style="--fill: <?= e((string) $item['percent']) ?>%"
              >
                <span class="journey-item-fill" aria-hidden="true"></span>
                <span class="journey-item-name"><?= e($item['label']) ?></span>
                <span class="journey-item-meta"><?= e(money((int) $item['raised_cents'])) ?> of <?= e(money((int) $item['goal_cents'])) ?></span>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<dialog class="journey-donate-box" id="journey-donate-box">
  <form class="stack" method="post" action="/checkout/journey-support" enctype="multipart/form-data">
    <?= App\Csrf::field() ?>
    <input type="hidden" name="blurb" value="">
    <input type="hidden" name="aspect" value="">
    <p class="kicker">Journey sponsorship</p>
    <h2 id="journey-donate-title">Sponsor this item</h2>
    <label>Donation amount (CAD) <input type="number" min="5" step="1" name="custom_amount" value="25" required></label>
    <div class="journey-amount-suggest" role="group" aria-label="Suggested donation amounts">
      <?php foreach ([25, 50, 100, 150, 200, 250] as $suggestedAmount): ?>
        <button class="journey-amount-btn" type="button" data-amount="<?= (int) $suggestedAmount ?>">$<?= (int) $suggestedAmount ?></button>
      <?php endforeach; ?>
    </div>
    <label>Name <input name="display_name" required></label>
    <label>Email <input type="email" name="email" required></label>
    <label class="choice"><input type="checkbox" name="is_public" value="1"> Show my name publicly</label>
    <?php require APP_ROOT . '/views/pages/_logo-field.php'; ?>
    <div class="btn-row">
      <button class="btn" type="submit">Continue to payment</button>
      <button class="btn btn-secondary" type="button" data-close-donate>Cancel</button>
    </div>
  </form>
</dialog>

<?php if (!empty($journey['updates'])): ?>
  <section class="band">
    <div class="wrap band-inner">
      <h2>Stories and updates</h2>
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
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endif; ?>
<script src="<?= e(asset('js/journey.js')) ?>"></script>
