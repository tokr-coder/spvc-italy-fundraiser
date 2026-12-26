<?php
$inQueue = in_array($item['moderation_status'], ['pending', 'flagged'], true) && $item['payment_status'] === 'paid';
$approved = $item['moderation_status'] === 'approved';
$waitingRevision = $item['moderation_status'] === 'revision_requested';
$message = $text ? App\Services\TextTileRenderer::messageFromContent($text) : '';
?>
<p><a href="/admin/moderation">Back to queue</a><?php if (!empty($queueCount)): ?> · <?= (int) $queueCount ?> waiting<?php endif; ?></p>
<h1>Review submission #<?= (int) $item['id'] ?></h1>
<p>Tile <?= (int) $item['row_index'] + 1 ?>, <?= (int) $item['col_index'] + 1 ?> · <?= e($item['flag_section']) ?> · <?= e($item['moderation_status']) ?></p>
<p>Sponsor <?= e($item['display_name']) ?> · <?= e($item['email']) ?><?php if ($item['phone']): ?> · <?= e($item['phone']) ?><?php endif; ?></p>
<div class="review-grid">
  <?php if ($media): ?>
    <figure class="card"><figcaption>Original</figcaption><img src="/media/private/original/<?= (int) $item['id'] ?>" alt="Original upload"></figure>
  <?php endif; ?>
  <figure class="card"><figcaption>Processed preview</figcaption><img src="/media/private/processed/<?= (int) $item['id'] ?>" alt="Processed tile preview"></figure>
</div>
<?php if ($text): ?>
  <article class="card">
    <h2>Message</h2>
    <p><?= nl2br(e($message)) ?></p>
  </article>
<?php endif; ?>
<?php if ($waitingRevision && !empty($item['revision_token'])): ?>
  <article class="card">
    <h2>Revision link</h2>
    <p>Send this link to the sponsor so they can replace the tile.</p>
    <p><a href="/mosaic/revise/<?= e($item['revision_token']) ?>"><?= e(url('/mosaic/revise/' . $item['revision_token'])) ?></a></p>
    <?php if ($item['revision_notes']): ?><p><?= e($item['revision_notes']) ?></p><?php endif; ?>
  </article>
<?php endif; ?>
<details class="card">
  <summary>AI moderation and history</summary>
  <?php foreach ($moderation as $row): ?>
    <p><?= e($row['provider']) ?> · <?= e($row['model']) ?> · <?= $row['flagged'] ? 'Flagged' : 'No flag' ?></p>
    <pre><?= e($row['categories_json']) ?></pre>
  <?php endforeach; ?>
  <ul><?php foreach ($history as $row): ?><li><?= e($row['created_at']) ?> · <?= e($row['action']) ?> · <?= e($row['notes']) ?></li><?php endforeach; ?></ul>
</details>
<form class="card stack review-actions" method="post" id="review-form">
  <?= App\Csrf::field() ?>
  <label>Notes <textarea name="notes" rows="2" placeholder="Optional. Shown to the sponsor if you reject."></textarea></label>
  <div class="btn-row">
    <?php if ($inQueue || $waitingRevision): ?>
      <button class="btn btn-secondary" name="action" value="approve" id="approve-btn">Approve</button>
      <button class="btn" name="action" value="reject" id="reject-btn">Reject</button>
    <?php endif; ?>
    <?php if ($approved): ?>
      <button class="btn" name="action" value="remove" id="remove-btn">Remove from public mosaic</button>
    <?php endif; ?>
  </div>
  <?php if ($inQueue): ?>
    <p class="muted">Flagged tiles stay hidden until you approve or reject them. Approve publishes the tile. Reject sends it back to the sponsor for revision. Shortcuts: A approve, R reject.</p>
  <?php endif; ?>
</form>
<script src="<?= e(asset('js/review.js')) ?>"></script>
