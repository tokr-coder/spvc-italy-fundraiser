<h1>Team</h1>
<p>Publish player details only when consent is on file. Contact information is never shown publicly.</p>
<?php foreach ($members as $member): ?>
  <form class="card stack" method="post">
    <?= App\Csrf::field() ?>
    <input type="hidden" name="id" value="<?= (int) $member['id'] ?>">
    <label>Role
      <select name="role">
        <?php foreach (['player','coach','staff'] as $role): ?>
          <option value="<?= $role ?>" <?= $member['role'] === $role ? 'selected' : '' ?>><?= $role ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Name <input name="display_name" value="<?= e($member['display_name']) ?>"></label>
    <label>Number <input name="jersey_number" value="<?= e($member['jersey_number']) ?>"></label>
    <label>Bio <textarea name="bio"><?= e($member['bio']) ?></textarea></label>
    <label>Fundraising message <textarea name="fundraising_message"><?= e($member['fundraising_message']) ?></textarea></label>
    <label>Photo path <input name="photo_path" value="<?= e($member['photo_path']) ?>"></label>
    <label>Sort <input type="number" name="sort_order" value="<?= (int) $member['sort_order'] ?>"></label>
    <label><input type="checkbox" name="is_published" value="1" <?= $member['is_published'] ? 'checked' : '' ?>> Published</label>
    <label><input type="checkbox" name="consent_on_file" value="1" <?= $member['consent_on_file'] ? 'checked' : '' ?>> Consent on file</label>
    <button class="btn" type="submit">Save</button>
    <button class="btn" type="submit" name="delete_id" value="<?= (int) $member['id'] ?>">Remove</button>
  </form>
<?php endforeach; ?>
<form class="card stack" method="post">
  <?= App\Csrf::field() ?>
  <h2>Add member</h2>
  <label>Role <select name="role"><option>player</option><option>coach</option><option>staff</option></select></label>
  <label>Name <input name="display_name" required></label>
  <label>Photo path <input name="photo_path" value="assets/img/placeholder-team.svg"></label>
  <button class="btn" type="submit">Add</button>
</form>
