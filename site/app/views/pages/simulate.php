<h1>Local payment simulation</h1>
<p>This screen is only available in local development. It records a paid status without contacting Stripe.</p>
<?php if ($payment): ?>
  <p><?= e($payment['purpose']) ?> · <?= e(money((int) $payment['amount_cents'])) ?></p>
  <form method="post"><?= App\Csrf::field() ?><button class="btn" type="submit">Mark as paid</button></form>
  <?php if (($payment['purpose'] ?? '') === 'tile'): ?>
    <form method="post" action="/mosaic/change-square/<?= e($payment['public_ref']) ?>"><?= App\Csrf::field() ?><button class="btn btn-secondary" type="submit">Choose a different square</button></form>
  <?php endif; ?>
<?php endif; ?>
