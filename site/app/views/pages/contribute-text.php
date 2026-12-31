<section class="page-hero">
  <div class="wrap split">
    <form class="card stack" method="post" action="/mosaic/contribute/<?= (int) $tile['id'] ?>" id="text-tile-form" enctype="multipart/form-data" data-section="<?= e($tile['flag_section']) ?>" data-max="<?= (int) $config['text_max_chars'] ?>">
      <?= App\Csrf::field() ?>
      <input type="hidden" name="type" value="text">
      <h1>Text-only tile</h1>
      <p>Maximum <?= (int) $config['text_max_chars'] ?> characters. Line breaks are kept on the tile.</p>
      <label>Message
        <textarea name="message" id="message" rows="5" maxlength="<?= (int) $config['text_max_chars'] ?>" required><?= e((string) (($draft ?? [])['message'] ?? '')) ?></textarea>
      </label>
      <p id="message-count">0 / <?= (int) $config['text_max_chars'] ?></p>
      <?php require APP_ROOT . '/views/pages/_sponsor-fields.php'; ?>
      <button class="btn" type="submit">Continue to payment</button>
      <button class="btn btn-secondary" type="submit" name="change_square" value="1" formnovalidate>Save and choose a different square</button>
    </form>
    <aside class="card">
      <h2>Live preview</h2>
      <div class="preview-box">
        <img id="text-preview" alt="Text tile preview" hidden>
        <p class="preview-placeholder" id="text-preview-placeholder">Type a message to preview the tile.</p>
      </div>
      <p id="text-preview-status">Type a message to preview the tile.</p>
    </aside>
  </div>
</section>
<script src="<?= e(asset('js/text-preview.js')) ?>"></script>
