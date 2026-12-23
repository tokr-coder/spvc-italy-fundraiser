<section class="section">
  <div class="wrap">
    <h1>Build the Italian Flag</h1>
    <p class="lede">Each tile is <?= e(money((int) $config['tile_price_cents'], $config['currency'])) ?>. Choose an open square, then add a photo, selfie, or text message. Paid tiles stay hidden until an administrator approves the content.</p>
    <?php if (!empty($draft)): ?>
      <p class="notice success">Your tile details are saved. Choose a different square to place the same image or message. The preview will use that square’s flag colour.</p>
    <?php endif; ?>
    <div class="legend">
      <span><i class="swatch" style="background:#fff;border:1px solid #ccc"></i>Available</span>
      <span><i class="swatch" style="background:#d9c27a"></i>Reserved or pending</span>
      <span><i class="swatch" style="background:#0f7a43"></i>Approved</span>
    </div>
    <div class="mosaic-scroll">
    <div class="mosaic-grid" style="grid-template-columns: repeat(<?= (int) $config['cols_count'] ?>, 1fr);" id="mosaic-grid">
      <?php foreach ($tiles as $tile):
        $public = !empty($tile['public_visible']);
        $available = $tile['status'] === 'available';
      ?>
        <?php if ($public): ?>
          <a class="mosaic-cell <?= e($tile['flag_section']) ?>" href="/mosaic/tile/<?= (int) $tile['id'] ?>" title="View tile">
            <img src="/<?= e($tile['public_image']) ?>" alt="Approved mosaic tile">
          </a>
        <?php elseif ($available): ?>
          <a class="mosaic-cell <?= e($tile['flag_section']) ?>" href="/mosaic/contribute/<?= (int) $tile['id'] ?>" title="Sponsor this tile"></a>
        <?php else: ?>
          <span class="mosaic-cell taken <?= e($tile['flag_section']) ?>" title="Reserved or awaiting approval" style="background:#d9c27a"></span>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    </div>
  </div>
</section>
