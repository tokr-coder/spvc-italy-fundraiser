<h1>Mosaic</h1>
<form class="card stack" method="post">
  <?= App\Csrf::field() ?>
  <label>Rows <input type="number" name="rows_count" value="<?= (int) $config['rows_count'] ?>"></label>
  <label>Columns <input type="number" name="cols_count" value="<?= (int) $config['cols_count'] ?>"></label>
  <label>Tile price CAD <input name="tile_price" value="<?= e((string) ($config['tile_price_cents'] / 100)) ?>"></label>
  <label>Text max characters <input type="number" name="text_max_chars" value="<?= (int) $config['text_max_chars'] ?>"></label>
  <label>Reservation minutes <input type="number" name="reservation_minutes" value="<?= (int) $config['reservation_minutes'] ?>"></label>
  <label>Tile pixels <input type="number" name="tile_pixel_size" value="<?= (int) $config['tile_pixel_size'] ?>"></label>
  <label>Export tile size <input type="number" name="export_tile_size" value="<?= (int) $config['export_tile_size'] ?>"></label>
  <label><input type="checkbox" name="image_grayscale" value="1" <?= $config['image_grayscale'] ? 'checked' : '' ?>> Grayscale image tiles</label>
  <label>Brightness <input type="number" name="image_brightness" value="<?= (int) $config['image_brightness'] ?>"></label>
  <label>Contrast <input type="number" name="image_contrast" value="<?= (int) $config['image_contrast'] ?>"></label>
  <label>Tint strength <input name="image_tint_strength" value="<?= e((string) $config['image_tint_strength']) ?>"></label>
  <label>Live poll seconds <input type="number" name="poll_seconds" value="<?= (int) $config['poll_seconds'] ?>"></label>
  <button class="btn" type="submit">Save mosaic settings</button>
</form>
<p><a href="/admin/export">Export high-resolution mosaic</a> · <a href="/mosaic/live">Open live display</a></p>
<div class="mosaic-grid" style="grid-template-columns: repeat(<?= (int) $config['cols_count'] ?>, 1fr);">
  <?php foreach ($tiles as $tile): ?>
    <a class="mosaic-cell <?= e($tile['flag_section']) ?>" href="<?= $tile['submission_id'] ? '/admin/moderation/' . (int) $tile['submission_id'] : '/admin/mosaic' ?>" title="<?= e($tile['status']) ?>"></a>
  <?php endforeach; ?>
</div>
