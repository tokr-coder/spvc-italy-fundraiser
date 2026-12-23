<?php
$filters = [
    'queue' => 'Queue',
    'revision_requested' => 'Waiting for revision',
    'approved' => 'Approved',
    'rejected' => 'Rejected',
    'all' => 'All',
];
$current = $filters[$status] ?? 'Queue';
?>
<h1>Moderation</h1>
<p class="moderation-current">Viewing <strong><?= e($current) ?></strong></p>
<nav class="moderation-filters" aria-label="Moderation lists">
  <?php foreach ($filters as $key => $label): ?>
    <a href="/admin/moderation?status=<?= e($key) ?>"<?= $status === $key ? ' aria-current="page" class="is-current"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
<?php if ($status === 'queue' && $items): ?>
  <p><a class="btn" href="/admin/moderation/<?= (int) $items[0]['id'] ?>">Review next</a></p>
<?php endif; ?>
<table class="admin-table">
  <tr><th>ID</th><th>Tile</th><th>Type</th><th>Sponsor</th><th>Payment</th><th>Moderation</th><th>Date</th></tr>
  <?php foreach ($items as $item): ?>
    <tr>
      <td><a href="/admin/moderation/<?= (int) $item['id'] ?>"><?= (int) $item['id'] ?></a></td>
      <td><?php if ($item['row_index'] === null): ?>Cleared<?php else: ?><?= (int) $item['row_index'] + 1 ?>, <?= (int) $item['col_index'] + 1 ?> · <?= e($item['flag_section']) ?><?php endif; ?></td>
      <td><?= e($item['submission_type']) ?></td>
      <td><?= e($item['display_name']) ?></td>
      <td><?= e($item['payment_status']) ?></td>
      <td><?= e($item['moderation_status']) ?></td>
      <td><?= e($item['created_at']) ?></td>
    </tr>
  <?php endforeach; ?>
</table>
<?php if (!$items): ?>
  <p>Nothing in this list.</p>
<?php endif; ?>
