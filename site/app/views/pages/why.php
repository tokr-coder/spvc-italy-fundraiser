<?php
$teamPhoto = asset('img/team-photo.jpg');
$venice = asset('img/landmark-venice.jpg');
$verona = asset('img/landmark-verona.jpg');
$pordenone = asset('img/landmark-pordenone.jpg');
?>
<section class="page-hero">
  <div class="wrap split">
    <div>
      <p class="kicker">SPVC U17 Yellow · 22–30 March 2027</p>
      <h1>Why Italy</h1>
      <p class="lede"><?= nl2br(e($page['body'])) ?></p>
      <ul class="reason-list">
        <li>Play volleyball internationally at the Cornacchia World Cup in Pordenone.</li>
        <li>Share a sporting and cultural experience in Venice, Verona, and Pordenone.</li>
        <li>Learn from travel, teamwork, and a new community.</li>
        <li>Bring the experience back to Grande Prairie.</li>
      </ul>
      <div class="btn-row">
        <a class="btn" href="/donate">Donate</a>
        <a class="btn btn-secondary" href="/journey">Sponsor the journey</a>
      </div>
    </div>
    <figure class="photo-frame">
      <img src="<?= e($teamPhoto) ?>" alt="SPVC U17 Yellow team photo">
      <figcaption>SPVC U17 Yellow</figcaption>
    </figure>
  </div>
</section>

<section class="band" id="italy">
  <div class="wrap band-inner">
    <p class="kicker">Three Italian destinations</p>
    <h2>Venice, Verona, and Pordenone</h2>
    <p class="lede">The team spends time in Venice, Verona, and Pordenone. Confirmed travel and tournament plans are listed here. Ideas that are not booked stay labelled as possibilities.</p>
    <div class="dest-grid">
      <article class="dest-card">
        <div class="dest-art" style="background-image: url('<?= e($venice) ?>')" role="img" aria-label="Illustrated Venice canal and St Mark’s Square"></div>
        <div class="dest-copy">
          <p class="meta">Arrival city</p>
          <h3>Venice</h3>
          <p>The team arrives in Venice, spends an evening together in the historic centre, and later returns for a night near the airport before the flight home.</p>
          <p class="possible">Possible activities: a sunset gondola ride, a team picnic in St Mark’s Square, or a walk for gelato.</p>
        </div>
      </article>
      <article class="dest-card">
        <div class="dest-art" style="background-image: url('<?= e($verona) ?>')" role="img" aria-label="Illustrated Arena di Verona"></div>
        <div class="dest-copy">
          <p class="meta">Historic city</p>
          <h3>Verona</h3>
          <p>After Venice, the team travels to Verona, checks in, and spends the next morning in the city, including Holy Thursday.</p>
          <p class="possible">Possible activity: a group pasta-making session.</p>
        </div>
      </article>
      <article class="dest-card">
        <div class="dest-art" style="background-image: url('<?= e($pordenone) ?>')" role="img" aria-label="Illustrated Pordenone historic centre"></div>
        <div class="dest-copy">
          <p class="meta">Tournament host</p>
          <h3>Pordenone</h3>
          <p>Pordenone is the tournament city. The team stays in the area, walks the medieval streets, and plays in the Cornacchia World Cup.</p>
          <p class="possible">Possible activity after opening ceremonies: exploring and gelato.</p>
        </div>
      </article>
    </div>
  </div>
</section>

<section class="band" id="tournament">
  <div class="wrap band-inner">
    <p class="kicker">Cornacchia World Cup</p>
    <h2>Tournament in Pordenone</h2>
    <p class="lede">The Cornacchia World Cup runs 26–29 March 2027. Match times will be posted later. After awards, the team returns to Venice for the night.</p>
    <div class="cards tournament-days">
      <article class="card">
        <p class="meta">Friday 26 March</p>
        <h3>Opening ceremony</h3>
        <p>Teams reach the main square through the medieval alleys. The gathering starts at 4:15 p.m. at the Pordenone Exhibition Center, and the confetti show follows at 5:00 p.m. in Piazza XX Settembre.</p>
      </article>
      <article class="card">
        <p class="meta">Saturday 27 March</p>
        <h3>Qualification matches</h3>
        <p>Three qualification matches. The day’s schedule will be posted later.</p>
      </article>
      <article class="card">
        <p class="meta">Sunday 28 March</p>
        <h3>Quarter-finals and party</h3>
        <p>Quarter-finals during the day. The tournament party runs from 7:00 p.m. to 10:30 p.m. at the Pordenone Exhibition Center, with free entry.</p>
      </article>
      <article class="card">
        <p class="meta">Monday 29 March</p>
        <h3>Finals and awards</h3>
        <p>Semifinals, finals, and awards. Every team receives a trophy. Times are still to be determined. After awards, the team travels back to Venice.</p>
      </article>
    </div>
  </div>
</section>
