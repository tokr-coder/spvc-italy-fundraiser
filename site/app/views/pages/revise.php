<section class="page-hero">
  <div class="wrap">
    <article class="card checkout-card">
      <p class="kicker">Italian flag mosaic</p>
      <h1>Revise your tile</h1>
      <p><?= e($submission['revision_notes']) ?></p>
      <form class="stack" method="post" enctype="multipart/form-data">
        <?= App\Csrf::field() ?>
        <input type="hidden" name="type" value="<?= e($submission['submission_type']) ?>">
        <?php if ($submission['submission_type'] === 'text'): ?>
          <label>Message
            <textarea name="message" rows="5" maxlength="<?= (int) $config['text_max_chars'] ?>" required><?= e($message ?? '') ?></textarea>
          </label>
          <p>Maximum <?= (int) $config['text_max_chars'] ?> characters. Line breaks are kept on the tile.</p>
        <?php else: ?>
          <label>Replacement image <input type="file" name="image" accept="image/*" required></label>
        <?php endif; ?>
        <label class="choice"><input type="checkbox" name="consent" value="1" required> I confirm this revised content can be reviewed for publication.</label>
        <input type="hidden" name="display_name" value="revision">
        <input type="hidden" name="email" value="revision@example.com">
        <button class="btn" type="submit">Submit revision</button>
      </form>
    </article>
  </div>
</section>
