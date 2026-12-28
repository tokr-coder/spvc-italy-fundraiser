<section class="page-hero">
  <div class="wrap">
    <p class="kicker">Italian flag mosaic</p>
    <h1>Sponsor tile <?= (int) $tile['row_index'] + 1 ?>, <?= (int) $tile['col_index'] + 1 ?></h1>
    <p class="lede">This square sits in the <?= e($tile['flag_section']) ?> band of the flag. Choose how you want to appear.</p>
    <div class="tile-choice">
      <a class="card" href="/mosaic/contribute/<?= (int) $tile['id'] ?>?type=photo"><h2>Photo or logo</h2><p>Upload a photo, business logo, or other image, then crop it.</p></a>
      <a class="card" href="/mosaic/contribute/<?= (int) $tile['id'] ?>?type=selfie"><h2>Selfie</h2><p>Take a photo with your camera or upload one from your phone.</p></a>
      <a class="card" href="/mosaic/contribute/<?= (int) $tile['id'] ?>?type=text"><h2>Text-only tile</h2><p>Share a short message with a live preview. Line breaks are kept.</p></a>
    </div>
  </div>
</section>
