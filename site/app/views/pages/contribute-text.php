<section class="section">
  <div class="wrap split">
    <form class="card stack" method="post" action="/mosaic/contribute/<?= (int) $tile['id'] ?>" id="text-tile-form" data-section="<?= e($tile['flag_section']) ?>" data-max="<?= (int) $config['text_max_chars'] ?>">
      <?= App\Csrf::field() ?>
      <input type="hidden" name="type" value="text">
      <h1>Text-only tile</h1>
      <p>Maximum <?= (int) $config['text_max_chars'] ?> characters across all fields.</p>
      <label>Name <input name="headline" id="headline" maxlength="80"></label>
      <label>Business or organization <input name="organization" id="organization" maxlength="80"></label>
      <label>Short message <textarea name="message" id="message" rows="3"></textarea></label>
      <label>Dedication <input name="dedication" id="dedication" maxlength="80"></label>
      <?php require APP_ROOT . '/views/pages/_sponsor-fields.php'; ?>
      <button class="btn" type="submit">Continue to payment</button>
    </form>
    <aside class="card">
      <h2>Live preview</h2>
      <div class="preview-box"><img id="text-preview" alt="Text tile preview"></div>
      <p id="text-preview-status"></p>
    </aside>
  </div>
</section>
<script src="/assets/js/text-preview.js"></script>
