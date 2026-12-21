<section class="section">
  <div class="wrap split">
    <img src="/media/tiles/tile-<?= (int) $tile['id'] ?>.jpg" alt="Approved mosaic tile">
    <div>
      <h1>Mosaic tile</h1>
      <?php if (!empty($tile['is_public'])): ?>
        <p>Sponsored by <?= e($tile['display_name']) ?></p>
        <?php if ($tile['website_url']): ?><p><a href="<?= e($tile['website_url']) ?>" rel="noopener">Sponsor website</a></p><?php endif; ?>
      <?php endif; ?>
      <?php if ($tile['submission_type'] === 'text'): ?>
        <p><?= e($tile['headline']) ?></p>
        <p><?= e($tile['organization']) ?></p>
        <p><?= e($tile['message']) ?></p>
        <p><?= e($tile['dedication']) ?></p>
      <?php endif; ?>
      <p><a href="/mosaic">Back to the flag</a></p>
    </div>
  </div>
</section>
