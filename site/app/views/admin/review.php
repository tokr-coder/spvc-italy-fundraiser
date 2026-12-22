<h1>Review submission #<?= (int) $item['id'] ?></h1>
<p>Tile <?= (int) $item['row_index'] + 1 ?>, <?= (int) $item['col_index'] + 1 ?> · <?= e($item['flag_section']) ?></p>
<p>Payment <?= e($item['payment_status']) ?> · <?= e($item['public_ref']) ?> · <?= e((string) $item['stripe_checkout_session_id']) ?></p>
<p>Sponsor <?= e($item['display_name']) ?> · <?= e($item['email']) ?> · <?= e($item['phone']) ?></p>
<div class="review-grid">
  <?php if ($media): ?>
    <figure class="card"><figcaption>Original</figcaption><img src="/media/private/original/<?= (int) $item['id'] ?>" alt="Original upload"></figure>
  <?php endif; ?>
  <figure class="card"><figcaption>Processed preview</figcaption><img src="/media/private/processed/<?= (int) $item['id'] ?>" alt="Processed tile preview"></figure>
</div>
<?php if ($text): ?>
  <article class="card">
    <p><?= e($text['headline']) ?></p>
    <p><?= e($text['organization']) ?></p>
    <p><?= e($text['message']) ?></p>
    <p><?= e($text['dedication']) ?></p>
  </article>
<?php endif; ?>
<h2>AI moderation</h2>
<?php foreach ($moderation as $row): ?>
  <article class="card">
    <p><?= e($row['provider']) ?> · <?= e($row['model']) ?> · <?= $row['flagged'] ? 'Flagged' : 'No flag' ?></p>
    <pre><?= e($row['categories_json']) ?></pre>
  </article>
<?php endforeach; ?>
<form class="card stack" method="post">
  <?= App\Csrf::field() ?>
  <label>Notes <textarea name="notes"></textarea></label>
  <button class="btn" name="action" value="approve">Approve</button>
  <button class="btn" name="action" value="reject">Reject</button>
  <button class="btn btn-secondary" name="action" value="revise">Request revision</button>
  <button class="btn btn-secondary" name="action" value="regenerate">Regenerate tile</button>
  <button class="btn" name="action" value="remove">Remove from public mosaic</button>
</form>
<h2>History</h2>
<ul><?php foreach ($history as $row): ?><li><?= e($row['created_at']) ?> · <?= e($row['action']) ?> · <?= e($row['notes']) ?></li><?php endforeach; ?></ul>
