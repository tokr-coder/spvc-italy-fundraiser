<h1>Sponsors</h1>
<?php foreach ($sponsors as $sponsor): ?>
  <form class="card stack" method="post">
    <?= App\Csrf::field() ?>
    <input type="hidden" name="id" value="<?= (int) $sponsor['id'] ?>">
    <label>Public name <input name="display_name" value="<?= e($sponsor['display_name']) ?>"></label>
    <label>Website <input name="website_url" value="<?= e($sponsor['website_url']) ?>"></label>
    <label>Recognition <textarea name="recognition_blurb"><?= e($sponsor['recognition_blurb']) ?></textarea></label>
    <label><input type="checkbox" name="is_public" value="1" <?= $sponsor['is_public'] ? 'checked' : '' ?>> Show publicly</label>
    <p>Private email: <?= e($sponsor['email']) ?></p>
    <button class="btn" type="submit">Save</button>
  </form>
<?php endforeach; ?>
