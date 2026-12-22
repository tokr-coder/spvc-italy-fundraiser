<h1>Dashboard</h1>
<div class="stat-grid">
  <article class="card"><h2>Raised</h2><p><?= e(money((int) $dash['raised_cents'])) ?></p></article>
  <article class="card"><h2>Pending payments</h2><p><?= e(money((int) $dash['pending_cents'])) ?></p></article>
  <article class="card"><h2>Paid, awaiting approval</h2><p><?= (int) ($dash['tiles']['pending_approval'] ?? 0) ?></p></article>
  <article class="card"><h2>Approved tiles</h2><p><?= (int) ($dash['tiles']['approved'] ?? 0) ?></p></article>
  <article class="card"><h2>Rejected</h2><p><?= (int) ($dash['tiles']['rejected'] ?? 0) ?></p></article>
  <article class="card"><h2>Available tiles</h2><p><?= (int) ($dash['tiles']['available'] ?? 0) ?></p></article>
</div>
<h2>Recent sponsorships</h2>
<table class="admin-table">
  <tr><th>Ref</th><th>Purpose</th><th>Amount</th><th>Status</th></tr>
  <?php foreach ($dash['recent_payments'] as $payment): ?>
    <tr><td><?= e($payment['public_ref']) ?></td><td><?= e($payment['purpose']) ?></td><td><?= e(money((int) $payment['amount_cents'])) ?></td><td><?= e($payment['status']) ?></td></tr>
  <?php endforeach; ?>
</table>
<h2>Recent activity</h2>
<ul>
  <?php foreach ($dash['recent_activity'] as $row): ?>
    <li><?= e($row['created_at']) ?> · <?= e($row['action']) ?> · <?= e($row['details']) ?></li>
  <?php endforeach; ?>
</ul>
