<h1>Local payment simulation</h1>
<p>This screen is only available in local development. It records a paid status without contacting Stripe.</p>
<?php if ($payment): ?>
  <p><?= e($payment['purpose']) ?> · <?= e(money((int) $payment['amount_cents'])) ?></p>
  <form method="post"><?= App\Csrf::field() ?><button class="btn" type="submit">Mark as paid</button></form>
<?php endif; ?>
