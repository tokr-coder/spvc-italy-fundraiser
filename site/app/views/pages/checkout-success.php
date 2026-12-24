<section class="section"><div class="wrap card">
  <h1>Thank you</h1>
  <?php if ($payment): ?>
    <p>Payment reference <?= e($payment['public_ref']) ?>.</p>
    <p id="pay-status" data-ref="<?= e($payment['public_ref']) ?>">Current status: <?= e($payment['status']) ?>.</p>
    <?php if ($payment['purpose'] === 'tile'): ?>
      <p>If this was a mosaic tile, the image or message stays hidden until an administrator approves it. The fundraising total includes the payment once it is confirmed.</p>
    <?php endif; ?>
  <?php else: ?>
    <p>We could not find that payment reference.</p>
  <?php endif; ?>
</div></section>
<script src="<?= e(asset('js/payment-status.js')) ?>"></script>
