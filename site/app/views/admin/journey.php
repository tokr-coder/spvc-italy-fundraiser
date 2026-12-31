<h1>Journey updates</h1>
<p>Published updates appear on the public Journey page under Stories and updates.</p>
<form class="card stack" method="post">
  <?= App\Csrf::field() ?>
  <input type="hidden" name="action" value="update">
  <h2>Add update</h2>
  <label>Title <input name="title" required></label>
  <label>Body <textarea name="body" required></textarea></label>
  <label>Media URL <input name="media_url"></label>
  <label>Media type <select name="media_type"><option value="none">None</option><option value="photo">Photo</option><option value="video">Video</option></select></label>
  <label><input type="checkbox" name="is_published" value="1" checked> Published</label>
  <button class="btn" type="submit">Add update</button>
</form>
<?php if (!$updates): ?>
  <p>No journey updates yet.</p>
<?php endif; ?>
<?php foreach ($updates as $update): ?>
  <form class="card stack" method="post">
    <?= App\Csrf::field() ?>
    <input type="hidden" name="action" value="save_update">
    <input type="hidden" name="id" value="<?= (int) $update['id'] ?>">
    <h2><?= e($update['title']) ?></h2>
    <p class="muted"><?= !empty($update['is_published']) ? 'Published' : 'Unpublished' ?> · <?= e((string) $update['created_at']) ?></p>
    <label>Title <input name="title" value="<?= e($update['title']) ?>" required></label>
    <label>Body <textarea name="body" required><?= e($update['body']) ?></textarea></label>
    <label>Media URL <input name="media_url" value="<?= e((string) ($update['media_url'] ?? '')) ?>"></label>
    <label>Media type
      <select name="media_type">
        <option value="none" <?= ($update['media_type'] ?? '') === 'none' ? 'selected' : '' ?>>None</option>
        <option value="photo" <?= ($update['media_type'] ?? '') === 'photo' ? 'selected' : '' ?>>Photo</option>
        <option value="video" <?= ($update['media_type'] ?? '') === 'video' ? 'selected' : '' ?>>Video</option>
      </select>
    </label>
    <label><input type="checkbox" name="is_published" value="1" <?= !empty($update['is_published']) ? 'checked' : '' ?>> Published</label>
    <div class="btn-row">
      <button class="btn" type="submit">Save update</button>
      <button class="btn btn-secondary" type="submit" name="action" value="delete_update" formnovalidate>Delete update</button>
    </div>
  </form>
<?php endforeach; ?>
