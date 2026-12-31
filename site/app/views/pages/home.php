<?php
$venice = asset('img/landmark-venice.jpg');
$verona = asset('img/landmark-verona.jpg');
$pordenone = asset('img/landmark-pordenone.jpg');
$teamPhoto = asset('img/team-photo.jpg');
$tilePrice = money((int) ($mosaicConfig['tile_price_cents'] ?? 3000), (string) ($mosaicConfig['currency'] ?? 'CAD'));
?>
<div class="home-canvas">
  <div class="home-art home-art-top" style="background-image: url('<?= e($venice) ?>')" aria-hidden="true"></div>
  <div class="home-wash home-wash-top" aria-hidden="true"></div>
  <div class="home-art home-art-bottom" style="background-image: url('<?= e($verona) ?>')" aria-hidden="true"></div>
  <div class="home-wash home-wash-bottom" aria-hidden="true"></div>

  <section class="hero home-hero">
    <div class="wrap hero-grid">
      <div class="hero-copy">
        <p class="kicker">SPVC U17 Yellow · 22–30 March 2027</p>
        <h1>A team journey from Grande Prairie to Italy</h1>
        <p class="lede">Nine days. Three Italian destinations. One unforgettable volleyball adventure.</p>
        <div class="btn-row">
          <a class="btn" href="/mosaic">Build the Italian flag</a>
          <a class="btn btn-secondary" href="/journey">See the journey</a>
          <a class="btn" href="/donate">Donate</a>
        </div>
      </div>
      <figure class="photo-frame">
        <img src="<?= e($teamPhoto) ?>" alt="SPVC U17 Yellow team photo">
        <figcaption>SPVC U17 Yellow</figcaption>
      </figure>
    </div>
  </section>

  <section class="band dest-band" id="destinations">
    <div class="wrap band-inner">
      <p class="kicker">Three Italian destinations</p>
      <h2>Venice, Verona, and Pordenone</h2>
      <p class="lede">The team arrives in Venice, spends time in Verona, then plays in Pordenone before returning to Venice.</p>
      <div class="dest-grid">
        <article class="dest-card">
          <div class="dest-art" style="background-image: url('<?= e($venice) ?>')" role="img" aria-label="Illustrated Venice canal and St Mark’s Square"></div>
          <div class="dest-copy">
            <p class="meta">Arrival city</p>
            <h3>Venice</h3>
            <p>Canals, a group evening in the historic centre, and a return overnight near the airport.</p>
            <p class="possible">Possible activities: a sunset gondola ride, a team picnic in St Mark’s Square, or a walk for gelato.</p>
          </div>
        </article>
        <article class="dest-card">
          <div class="dest-art" style="background-image: url('<?= e($verona) ?>')" role="img" aria-label="Illustrated Arena di Verona"></div>
          <div class="dest-copy">
            <p class="meta">Historic city</p>
            <h3>Verona</h3>
            <p>The Arena, historic streets, and a morning that includes Holy Thursday.</p>
            <p class="possible">Possible activity: a group pasta-making session.</p>
          </div>
        </article>
        <article class="dest-card">
          <div class="dest-art" style="background-image: url('<?= e($pordenone) ?>')" role="img" aria-label="Illustrated Pordenone historic centre"></div>
          <div class="dest-copy">
            <p class="meta">Tournament host</p>
            <h3>Pordenone</h3>
            <p>Medieval streets, the historic centre, and the Cornacchia World Cup.</p>
            <p class="possible">Possible activity after opening ceremonies: exploring and gelato.</p>
          </div>
        </article>
      </div>
    </div>
  </section>

  <section class="band tour-band" id="tournament">
    <div class="wrap band-inner split">
      <div class="panel">
        <p class="kicker">Cornacchia World Cup</p>
        <h2>Tournament preview</h2>
        <p>Pordenone, 26–29 March 2027. Opening ceremony on Friday, qualification matches on Saturday, quarter-finals and the tournament party on Sunday, then finals and awards on Monday.</p>
        <p><a href="/why#tournament">See the tournament details</a></p>
      </div>
      <div class="panel">
        <p class="meta">Opening ceremony</p>
        <h3>Piazza XX Settembre</h3>
        <p>Teams walk the medieval alleys to the main square. The confetti show follows at 5:00 p.m. Match times will be posted later.</p>
      </div>
    </div>
  </section>

  <section class="band team-band" id="team">
    <div class="wrap band-inner split">
      <figure class="photo-frame">
        <img src="<?= e($teamPhoto) ?>" alt="SPVC U17 Yellow posing together on court">
        <figcaption>SPVC U17 Yellow</figcaption>
      </figure>
      <div class="panel">
        <p class="kicker">Meet the team</p>
        <h2>SPVC U17 Yellow</h2>
        <p>A youth volleyball team from Grande Prairie travelling to Italy for an international tournament. Player names and individual profiles will appear on the team page once they are ready to share.</p>
        <div class="btn-row">
          <a class="btn btn-secondary" href="/team">Meet the team</a>
        </div>
      </div>
    </div>
  </section>

  <section class="band mosaic-band" id="mosaic">
    <div class="wrap band-inner">
      <div class="panel">
        <p class="kicker">Italian flag mosaic</p>
        <h2>Add a tile to the flag</h2>
        <p>Sponsor a square with a photo, selfie, logo, or short message. Each tile is <?= e($tilePrice) ?>. After payment, a tile appears on the flag unless moderation flags it for review.</p>
        <?php if (!empty($mosaicTiles) && !empty($mosaicConfig)): ?>
          <div class="mosaic-scroll home-mosaic-scroll">
            <div class="mosaic-grid home-mosaic-grid" style="grid-template-columns: repeat(<?= (int) $mosaicConfig['cols_count'] ?>, 1fr);">
              <?php foreach ($mosaicTiles as $tile):
                $public = !empty($tile['public_visible']);
                $available = $tile['status'] === 'available';
              ?>
                <?php if ($public): ?>
                  <a class="mosaic-cell <?= e($tile['flag_section']) ?>" href="/mosaic/tile/<?= (int) $tile['id'] ?>" title="View tile">
                    <img src="/<?= e($tile['public_image']) ?>" alt="Approved mosaic tile">
                  </a>
                <?php elseif ($available): ?>
                  <a class="mosaic-cell <?= e($tile['flag_section']) ?>" href="/mosaic/contribute/<?= (int) $tile['id'] ?>" title="Sponsor this tile"></a>
                <?php else: ?>
                  <span class="mosaic-cell taken <?= e($tile['flag_section']) ?>" title="Reserved or awaiting approval"></span>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
        <div class="btn-row">
          <a class="btn" href="/mosaic">Choose a tile</a>
        </div>
      </div>
    </div>
  </section>

  <?php
    $showSponsorLink = true;
    require APP_ROOT . '/views/partials/sponsor-carousels.php';
  ?>

  <section class="band why-band" id="why">
    <div class="wrap band-inner">
      <p class="kicker">Why we’re going</p>
      <h2>Play, travel, and grow as a team</h2>
      <div class="cards">
        <article class="card"><h3>International play</h3><p>Compete at the Cornacchia World Cup in Pordenone.</p></article>
        <article class="card"><h3>Three cities</h3><p>See Venice, Verona, and Pordenone together as a team.</p></article>
        <article class="card"><h3>Bring it home</h3><p>Share the experience back in Grande Prairie.</p></article>
      </div>
      <?php if (!empty($announcements)): ?>
        <h2>Recent updates</h2>
        <div class="cards">
          <?php foreach ($announcements as $item): ?>
            <article class="card journal-note">
              <p class="meta"><?= e(date('j F Y', strtotime((string) $item['published_at']))) ?></p>
              <h3><?= e($item['title']) ?></h3>
              <p><?= nl2br(e($item['body'])) ?></p>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>
