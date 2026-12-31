<h1>Payments</h1>
<p>Payment status comes from Stripe webhooks or local simulation. Recording a refund here does not change the Stripe dashboard by itself; issue the refund in Stripe, then record the resolution.</p>
<div class="table-scroll">
<table class="admin-table">
  <tr><th>Ref</th><th>Sponsor</th><th>Purpose</th><th>Amount</th><th>Status</th><th>Stripe session</th><th></th></tr>
  <?php foreach ($payments as $payment): ?>
    <tr>
      <td><?= e($payment['public_ref']) ?></td>
      <td><?= e($payment['display_name']) ?></td>
      <td>
        <?= e($payment['purpose']) ?>
        <?php
          $meta = json_decode((string) ($payment['metadata_json'] ?? ''), true);
          $journeyLabel = is_array($meta) ? trim((string) ($meta['journey_label'] ?? '')) : '';
        ?>
        <?php if ($journeyLabel !== ''): ?>
          <br><small><?= e($journeyLabel) ?></small>
        <?php endif; ?>
      </td>
      <td><?= e(money((int) $payment['amount_cents'])) ?></td>
      <td><?= e($payment['status']) ?></td>
      <td><?= e($payment['stripe_checkout_session_id']) ?></td>
      <td>
        <?php if ($payment['status'] === 'paid'): ?>
          <form class="refund-form" method="post" action="/admin/payments/<?= (int) $payment['id'] ?>">
            <?= App\Csrf::field() ?>
            <input type="hidden" name="action" value="refund">
            <input name="notes" placeholder="Refund notes">
            <button type="submit">Record refund</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
</table>
</div>
