<section class="page-hero">
  <div class="wrap">
    <p class="kicker">SPVC U17 Yellow · 22–30 March 2027</p>
    <h1>The Journey to Italy</h1>
    <p class="lede">Sponsor a named part of the trip. Choose getting there, Venice, Verona, or Pordenone, then pick a cost the itinerary actually includes for that part.</p>
  </div>
</section>

<?php foreach ($blurbs as $blurb): ?>
  <section class="band journey-blurb" id="<?= e($blurb['id']) ?>">
    <div class="wrap band-inner">
      <article class="journey-card">
        <?php if (!empty($blurb['image'])): ?>
          <div class="dest-art journey-art" style="background-image: url('<?= e(asset($blurb['image'])) ?>')" role="img" aria-label="Illustrated <?= e($blurb['title']) ?>"></div>
        <?php endif; ?>
        <div class="journey-copy">
          <p class="kicker"><?= e($blurb['kicker']) ?></p>
          <h2><?= e($blurb['title']) ?></h2>
          <p><?= e($blurb['body']) ?></p>
          <?php if (!empty($blurb['possible'])): ?>
            <p class="possible"><?= e($blurb['possible']) ?></p>
          <?php endif; ?>

          <form class="stack journey-support-form" method="post" action="/checkout/journey-support">
            <?= App\Csrf::field() ?>
            <input type="hidden" name="blurb" value="<?= e($blurb['id']) ?>">
            <label>Name <input name="display_name" required></label>
            <label>Email <input type="email" name="email" required></label>
            <label class="choice"><input type="checkbox" name="is_public" value="1"> Show my name publicly</label>
            <?php foreach ($blurb['aspects'] as $aspectKey => $aspectLabel): ?>
              <div class="aspect-row">
                <h3><?= e($aspectLabel) ?></h3>
                <div class="amount-row">
                  <?php foreach ($blurb['amounts'] as $cents): ?>
                    <button class="btn btn-secondary btn-small amount-btn" type="submit" name="choice" value="<?= e($aspectKey . ':' . ($cents / 100)) ?>">
                      <?= e(money((int) $cents)) ?>
                    </button>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endforeach; ?>
            <div class="custom-support">
              <label>Other sponsorship
                <select name="aspect">
                  <option value="">Choose a cost</option>
                  <?php foreach ($blurb['aspects'] as $aspectKey => $aspectLabel): ?>
                    <option value="<?= e($aspectKey) ?>"><?= e($aspectLabel) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label>Other amount (CAD) <input type="number" min="5" step="1" name="custom_amount" inputmode="decimal"></label>
              <button class="btn" type="submit">Sponsor another amount</button>
            </div>
          </form>
        </div>
      </article>
    </div>
  </section>
<?php endforeach; ?>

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
