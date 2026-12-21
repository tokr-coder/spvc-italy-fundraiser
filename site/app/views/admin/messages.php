<h1>Contact messages</h1>
<?php foreach ($items as $item): ?>
  <article class="card">
    <h2><?= e($item['subject']) ?></h2>
    <p><?= e($item['name']) ?> · <?= e($item['email']) ?> · <?= e($item['created_at']) ?></p>
    <p><?= nl2br(e($item['body'])) ?></p>
  </article>
<?php endforeach; ?>
