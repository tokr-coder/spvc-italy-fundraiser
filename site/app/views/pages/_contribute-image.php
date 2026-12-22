<section class="section">
  <div class="wrap split">
    <form class="card stack" method="post" enctype="multipart/form-data" action="/mosaic/contribute/<?= (int) $tile['id'] ?>">
      <?= App\Csrf::field() ?>
      <input type="hidden" name="type" value="<?= e($mode) ?>">
      <h1><?= $mode === 'selfie' ? 'Selfie tile' : 'Photo or logo tile' ?></h1>
      <?php if ($mode === 'selfie'): ?>
        <video id="camera" autoplay playsinline hidden></video>
        <button class="btn btn-secondary" type="button" id="start-camera">Use camera</button>
        <button class="btn btn-secondary" type="button" id="snap">Take selfie</button>
        <input type="hidden" name="selfie_data" id="selfie-data">
      <?php endif; ?>
      <label>Upload image <input type="file" name="image" id="image-input" accept="image/jpeg,image/png,image/webp,image/gif" <?= $mode === 'photo' ? 'required' : '' ?>></label>
      <canvas id="crop-canvas" width="400" height="400"></canvas>
      <input type="hidden" name="crop_x" id="crop_x" value="0">
      <input type="hidden" name="crop_y" id="crop_y" value="0">
      <input type="hidden" name="crop_w" id="crop_w" value="1">
      <input type="hidden" name="crop_h" id="crop_h" value="1">
      <?php require APP_ROOT . '/views/pages/_sponsor-fields.php'; ?>
      <button class="btn" type="submit">Continue to payment</button>
    </form>
    <aside class="card">
      <h2>Preview</h2>
      <p>The mosaic uses a square crop, then a consistent flag-colour treatment. Your original image is kept privately for review.</p>
      <div class="preview-box"><canvas id="preview-canvas" width="400" height="400"></canvas></div>
    </aside>
  </div>
</section>
<script src="/assets/js/crop.js"></script>
