<h1>Mosaic</h1>
<p><a href="/admin/export">Export high-resolution mosaic</a> · <a href="/mosaic/live">Open live display</a></p>
<p>Approved tiles are shown below. Click a tile to moderate it or remove it from the public flag.</p>
<div class="mosaic-scroll">
  <div class="mosaic-grid admin-mosaic" style="grid-template-columns: repeat(<?= (int) $config['cols_count'] ?>, 1fr);">
    <?php foreach ($tiles as $tile): ?>
      <?php
        $href = $tile['submission_id'] ? '/admin/moderation/' . (int) $tile['submission_id'] : '';
        $classes = 'mosaic-cell ' . $tile['flag_section'];
        if (in_array($tile['status'], ['paid_pending', 'revision_requested', 'rejected'], true)) {
            $classes .= ' pending';
        }
      ?>
      <?php if ($href): ?>
        <a class="<?= e($classes) ?>" href="<?= e($href) ?>" title="<?= e($tile['status']) ?>">
          <?php if (!empty($tile['public_image'])): ?>
            <img src="/<?= e($tile['public_image']) ?>" alt="Approved tile <?= (int) $tile['id'] ?>">
          <?php endif; ?>
        </a>
      <?php else: ?>
        <span class="<?= e($classes) ?>" title="<?= e($tile['status']) ?>"></span>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</div>
<form class="card stack" method="post" style="margin-top:1.2rem">
  <?= App\Csrf::field() ?>
  <input type="hidden" name="action" value="rerender">
  <p>Re-render text tiles after a layout change so existing messages use the tighter margins and larger type.</p>
  <button class="btn btn-secondary" type="submit">Re-render text tiles</button>
</form>
<h2>Mosaic settings</h2>
<form class="card stack" method="post">
  <?= App\Csrf::field() ?>
  <label>Rows <input type="number" name="rows_count" value="<?= (int) $config['rows_count'] ?>"></label>
  <label>Columns <input type="number" name="cols_count" value="<?= (int) $config['cols_count'] ?>"></label>
  <?php if (!empty($blockingTiles)): ?>
    <p>Rows and columns stay locked while <?= (int) $blockingTiles ?> square<?= (int) $blockingTiles === 1 ? ' is' : 's are' ?> reserved, awaiting approval, or approved. Removing a tile hides it. Reset the mosaic to clear every square, including removed ones, and then change the size.</p>
  <?php else: ?>
    <p>No active tiles remain, so rows and columns can be changed. Reset the mosaic if you also want every removed square cleared and made available again.</p>
  <?php endif; ?>
  <label>Tile price CAD <input name="tile_price" id="tile_price" value="<?= e((string) ($config['tile_price_cents'] / 100)) ?>"></label>
  <p id="mosaic-totals">This layout has <?= (int) $config['rows_count'] * (int) $config['cols_count'] ?> tiles. If every tile sold, the mosaic would raise <?= e(money((int) $config['rows_count'] * (int) $config['cols_count'] * (int) $config['tile_price_cents'])) ?>.</p>
  <label>Text max characters <input type="number" name="text_max_chars" value="<?= (int) $config['text_max_chars'] ?>"></label>
  <label>Reservation minutes <input type="number" name="reservation_minutes" value="<?= (int) $config['reservation_minutes'] ?>"></label>
  <label>Tile pixels <input type="number" name="tile_pixel_size" value="<?= (int) $config['tile_pixel_size'] ?>"></label>
  <label>Export tile size <input type="number" name="export_tile_size" value="<?= (int) $config['export_tile_size'] ?>"></label>
  <label><input type="checkbox" name="image_grayscale" value="1" <?= $config['image_grayscale'] ? 'checked' : '' ?>> Grayscale image tiles</label>
  <label>Brightness <input type="number" name="image_brightness" value="<?= (int) $config['image_brightness'] ?>"></label>
  <label>Contrast <input type="number" name="image_contrast" value="<?= (int) $config['image_contrast'] ?>"></label>
  <label>Tint strength <input name="image_tint_strength" value="<?= e((string) $config['image_tint_strength']) ?>"></label>
  <label>Live poll seconds <input type="number" name="poll_seconds" value="<?= (int) $config['poll_seconds'] ?>"></label>
  <label>Live idle wait seconds <input type="number" min="0" name="live_idle_seconds" value="<?= (int) ($config['live_idle_seconds'] ?? 60) ?>"></label>
  <label>Live idle linger seconds <input type="number" min="0" name="live_idle_linger_seconds" value="<?= (int) ($config['live_idle_linger_seconds'] ?? 20) ?>"></label>
  <label>Live idle message <input name="live_idle_message" maxlength="190" value="<?= e((string) ($config['live_idle_message'] ?? 'Buy a Tile')) ?>"></label>
  <p>After the live display has gone this many seconds without a newly revealed tile, the QR code and link zoom to the centre with the idle message. Set the wait to 0 to leave the QR in the bottom bar. After the zoom, the linger keeps the QR in the centre for that many seconds, then returns it to the bottom bar so the mosaic is visible again. Set the linger to 0 to keep the zoomed QR until a new tile appears.</p>
  <button class="btn" type="submit">Save mosaic settings</button>
</form>
<script>
(() => {
  const rows = document.querySelector('input[name=rows_count]');
  const cols = document.querySelector('input[name=cols_count]');
  const price = document.getElementById('tile_price');
  const totals = document.getElementById('mosaic-totals');
  function money(cents) {
    return '$' + (cents / 100).toLocaleString('en-CA', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' CAD';
  }
  function update() {
    const count = Math.max(0, Number(rows.value) || 0) * Math.max(0, Number(cols.value) || 0);
    const cents = Math.round((Number(price.value) || 0) * 100) * count;
    totals.textContent = 'This layout has ' + count + ' tiles. If every tile sold, the mosaic would raise ' + money(cents) + '.';
  }
  [rows, cols, price].forEach((input) => input && input.addEventListener('input', update));
})();
</script>
<h2>Reset mosaic</h2>
<form class="card stack" method="post">
  <?= App\Csrf::field() ?>
  <input type="hidden" name="action" value="reset">
  <p>Reset clears every square and rebuilds the current rows and columns. Payment records stay in the payments list. After a reset you can change the mosaic size.</p>
  <label class="choice"><input type="checkbox" name="confirm_reset" value="1" required> I understand this clears the mosaic</label>
  <button class="btn" type="submit">Reset mosaic</button>
</form>
