<section class="page-hero">
  <div class="wrap split">
    <img class="tile-photo" src="/media/tiles/tile-<?= (int) $tile['id'] ?>.jpg" alt="Approved mosaic tile">
    <div class="panel">
      <p class="kicker">Italian flag mosaic</p>
      <h1>Mosaic tile</h1>
      <?php if (!empty($tile['is_public'])): ?>
        <p>Sponsored by <?= e($tile['display_name']) ?></p>
        <?php if ($tile['website_url']): ?><p><a href="<?= e($tile['website_url']) ?>" rel="noopener">Sponsor website</a></p><?php endif; ?>
      <?php endif; ?>
      <?php if ($tile['submission_type'] === 'text'): ?>
        <p><?= nl2br(e(App\Services\TextTileRenderer::messageFromContent($tile))) ?></p>
      <?php endif; ?>
      <p><a href="/mosaic">Back to the flag</a></p>
    </div>
  </div>
</section>
