<h1>Moderation queue</h1>
<p>
  <a href="/admin/moderation?status=queue">Queue</a> ·
  <a href="/admin/moderation?status=approved">Approved</a> ·
  <a href="/admin/moderation?status=rejected">Rejected</a> ·
  <a href="/admin/moderation?status=all">All</a>
</p>
<table class="admin-table">
  <tr><th>ID</th><th>Tile</th><th>Type</th><th>Sponsor</th><th>Payment</th><th>Moderation</th><th>Date</th></tr>
  <?php foreach ($items as $item): ?>
    <tr>
      <td><a href="/admin/moderation/<?= (int) $item['id'] ?>"><?= (int) $item['id'] ?></a></td>
      <td><?= (int) $item['row_index'] + 1 ?>, <?= (int) $item['col_index'] + 1 ?> · <?= e($item['flag_section']) ?></td>
      <td><?= e($item['submission_type']) ?></td>
      <td><?= e($item['display_name']) ?></td>
      <td><?= e($item['payment_status']) ?></td>
      <td><?= e($item['moderation_status']) ?></td>
      <td><?= e($item['created_at']) ?></td>
    </tr>
  <?php endforeach; ?>
</table>
