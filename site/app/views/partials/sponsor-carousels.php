<?php
$sponsorBoard = $sponsorBoard ?? ['major' => [], 'smaller' => []];
$majorSponsors = $sponsorBoard['major'] ?? [];
$smallerSponsors = $sponsorBoard['smaller'] ?? [];
$smallerRows = $smallerRows ?? [];
$showSponsorLink = !empty($showSponsorLink);
?>
<?php if ($majorSponsors || $smallerSponsors || $showSponsorLink): ?>
<section class="band sponsor-showcase" id="sponsors">
  <div class="wrap band-inner">
    <div class="sponsor-showcase-head">
      <div>
        <p class="kicker">Thank you</p>
        <h2>Our sponsors</h2>
      </div>
      <?php if ($showSponsorLink): ?>
        <a class="btn btn-secondary" href="/sponsor#all-sponsors">View all sponsors</a>
      <?php endif; ?>
    </div>

    <?php if ($majorSponsors): ?>
      <div class="sponsor-carousel sponsor-carousel-major" data-sponsor-carousel>
        <div class="sponsor-carousel-toolbar">
          <h3>Major sponsors</h3>
          <button class="sponsor-carousel-pause" type="button" data-carousel-pause aria-pressed="false">Pause</button>
        </div>
        <div class="sponsor-carousel-viewport">
          <div class="sponsor-carousel-track">
            <?php for ($copy = 0; $copy < 2; $copy++): ?>
              <ul class="sponsor-carousel-list" <?= $copy === 1 ? 'aria-hidden="true"' : '' ?>>
                <?php foreach ($majorSponsors as $sponsor): ?>
                  <li class="sponsor-major-card">
                    <?php if ($sponsor['logo_path'] !== ''): ?>
                      <img src="/<?= e($sponsor['logo_path']) ?>" alt="<?= e($sponsor['display_name']) ?> logo">
                    <?php endif; ?>
                    <span><?= e($sponsor['display_name']) ?></span>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endfor; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($smallerSponsors): ?>
      <div class="sponsor-carousel sponsor-carousel-small" data-sponsor-carousel>
        <div class="sponsor-carousel-toolbar">
          <h3>Sponsors</h3>
          <button class="sponsor-carousel-pause" type="button" data-carousel-pause aria-pressed="false">Pause</button>
        </div>
        <div class="sponsor-carousel-viewport">
          <?php foreach ($smallerRows as $rowIndex => $row): ?>
            <div class="sponsor-carousel-row<?= $rowIndex % 2 === 1 ? ' is-reverse' : '' ?>">
              <div class="sponsor-carousel-track">
                <?php for ($copy = 0; $copy < 2; $copy++): ?>
                  <ul class="sponsor-carousel-list" <?= $copy === 1 ? 'aria-hidden="true"' : '' ?>>
                    <?php foreach ($row as $sponsor): ?>
                      <li class="sponsor-small-name"><?= e($sponsor['display_name']) ?></li>
                    <?php endforeach; ?>
                  </ul>
                <?php endfor; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>
