<h1>Website content</h1>
<form method="post" class="stack">
  <?= App\Csrf::field() ?>
  <?php foreach ($pages as $page): ?>
    <article class="card stack">
      <h2><?= e($page['slug']) ?></h2>
      <label>Title <input name="pages[<?= e($page['slug']) ?>][title]" value="<?= e($page['title']) ?>"></label>
      <label>Body <textarea name="pages[<?= e($page['slug']) ?>][body]" rows="5"><?= e($page['body']) ?></textarea></label>
    </article>
  <?php endforeach; ?>
  <button class="btn" type="submit">Save content</button>
</form>
