<h1>Announcements</h1>
<form class="card stack" method="post">
  <?= App\Csrf::field() ?>
  <label>Title <input name="title" required></label>
  <label>Body <textarea name="body" required></textarea></label>
  <label><input type="checkbox" name="is_published" value="1" checked> Published</label>
  <label><input type="checkbox" name="show_on_live" value="1"> Show on live mosaic</label>
  <button class="btn" type="submit">Add announcement</button>
</form>
<?php foreach ($items as $item): ?>
  <article class="card">
    <h2><?= e($item['title']) ?></h2>
    <p><?= nl2br(e($item['body'])) ?></p>
    <form method="post"><?= App\Csrf::field() ?><button name="delete_id" value="<?= (int) $item['id'] ?>">Delete</button></form>
  </article>
<?php endforeach; ?>
