<?php
$draft = $draft ?? null;
$sectionColor = match ($tile['flag_section']) {
    'green' => '#009246',
    'red' => '#ce2b37',
    default => '#f5f5f0',
};
?>
<section class="page-hero">
  <div class="wrap split">
    <form class="card stack" method="post" enctype="multipart/form-data" action="/mosaic/contribute/<?= (int) $tile['id'] ?>" id="image-tile-form" data-section="<?= e($tile['flag_section']) ?>"<?php if (!empty($draft['image_url'])): ?> data-draft-image="<?= e($draft['image_url']) ?>"<?php endif; ?>>
      <?= App\Csrf::field() ?>
      <input type="hidden" name="type" value="<?= e($mode) ?>">
      <h1><?= $mode === 'selfie' ? 'Selfie tile' : 'Photo or logo tile' ?></h1>
      <div class="square-note"><span>Square <?= (int) $tile['row_index'] + 1 ?>, <?= (int) $tile['col_index'] + 1 ?> · <?= e($tile['flag_section']) ?> section.</span>
        <details class="tip">
          <summary aria-label="About changing squares">?</summary>
          <span class="tip-popout">Use “Save and choose a different square” before payment if this tint or placement is not right.</span>
        </details>
      </div>
      <?php if ($mode === 'selfie'): ?>
        <video id="camera" autoplay playsinline hidden></video>
        <button class="btn btn-secondary" type="button" id="start-camera">Use camera</button>
        <button class="btn btn-secondary" type="button" id="snap">Take selfie</button>
        <input type="hidden" name="selfie_data" id="selfie-data">
      <?php endif; ?>
      <label>Upload image <input type="file" name="image" id="image-input" accept="image/jpeg,image/png,image/webp,image/gif" <?= $mode === 'photo' && empty($draft['original_path']) ? 'required' : '' ?>></label>
      <canvas id="crop-canvas" width="400" height="400" data-background="<?= e($sectionColor) ?>"></canvas>
      <div class="crop-zoom">
        <button class="btn btn-secondary btn-small" type="button" id="zoom-out" aria-label="Zoom out" disabled>−</button>
        <label class="crop-zoom-slider">Zoom
          <input type="range" id="zoom-slider" min="0" max="100" value="50" step="1" disabled>
        </label>
        <button class="btn btn-secondary btn-small" type="button" id="zoom-in" aria-label="Zoom in" disabled>+</button>
      </div>
      <p class="crop-hint">Drag the image to move it. Use the zoom controls, or pinch on a touch screen.</p>
      <input type="hidden" name="crop_x" id="crop_x" value="<?= e((string) ($draft['crop']['x'] ?? 0)) ?>">
      <input type="hidden" name="crop_y" id="crop_y" value="<?= e((string) ($draft['crop']['y'] ?? 0)) ?>">
      <input type="hidden" name="crop_w" id="crop_w" value="<?= e((string) ($draft['crop']['w'] ?? 1)) ?>">
      <input type="hidden" name="crop_h" id="crop_h" value="<?= e((string) ($draft['crop']['h'] ?? 1)) ?>">
      <?php require APP_ROOT . '/views/pages/_sponsor-fields.php'; ?>
      <button class="btn" type="submit">Continue to payment</button>
      <button class="btn btn-secondary" type="submit" name="change_square" value="1" formnovalidate>Save and choose a different square</button>
    </form>
    <aside class="card">
      <h2>Mosaic preview</h2>
      <p>This preview uses the same crop and colour treatment as the public tile. Use a PNG logo with transparency to keep the logo colours and sit on the flag background.</p>
      <div class="preview-box"><img id="preview-image" alt="Processed mosaic tile preview" hidden></div>
      <p id="preview-status">Upload an image to see the finished tile.</p>
    </aside>
  </div>
</section>
<script src="<?= e(asset('js/crop.js')) ?>"></script>
