<h1>Sponsors</h1>
<?php if (!$sponsors): ?>
  <p>No sponsors yet.</p>
<?php else: ?>
  <div class="table-scroll">
    <table class="admin-table">
      <thead>
        <tr>
          <th>Logo</th>
          <th>Public name</th>
          <th>Email</th>
          <th>Website</th>
          <th>Public</th>
          <th>Recognition</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($sponsors as $sponsor): ?>
          <tr>
            <td>
              <?php if (!empty($sponsor['logo_path'])): ?>
                <img class="admin-sponsor-logo" src="/<?= e(ltrim((string) $sponsor['logo_path'], '/')) ?>" alt="<?= e($sponsor['display_name']) ?> logo">
              <?php else: ?>
                <span class="muted">None</span>
              <?php endif; ?>
            </td>
            <td><?= e($sponsor['display_name']) ?></td>
            <td><?= e($sponsor['email']) ?></td>
            <td><?= e($sponsor['website_url']) ?></td>
            <td><?= !empty($sponsor['is_public']) ? 'Yes' : 'No' ?></td>
            <td><?= e($sponsor['recognition_blurb']) ?></td>
            <td>
              <button
                class="btn btn-small"
                type="button"
                data-edit-sponsor
                data-id="<?= (int) $sponsor['id'] ?>"
                data-display-name="<?= e($sponsor['display_name']) ?>"
                data-website-url="<?= e($sponsor['website_url']) ?>"
                data-recognition-blurb="<?= e($sponsor['recognition_blurb']) ?>"
                data-is-public="<?= !empty($sponsor['is_public']) ? '1' : '0' ?>"
                data-logo-path="<?= e((string) ($sponsor['logo_path'] ?? '')) ?>"
                data-logo-source="<?= e((string) ($sponsor['logo_source'] ?? '')) ?>"
              >Edit</button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<dialog class="sponsor-dialog" id="sponsor-dialog" aria-labelledby="sponsor-dialog-title">
  <form class="stack" method="post" enctype="multipart/form-data">
    <?= App\Csrf::field() ?>
    <h2 id="sponsor-dialog-title">Edit sponsor</h2>
    <input type="hidden" name="id" id="sponsor-id">
    <label>Public name <input name="display_name" id="sponsor-display-name" required></label>
    <label>Website <input name="website_url" id="sponsor-website-url"></label>
    <label>Recognition <textarea name="recognition_blurb" id="sponsor-recognition-blurb"></textarea></label>
    <label class="choice"><input type="checkbox" name="is_public" id="sponsor-is-public" value="1"> Show publicly</label>
    <div id="sponsor-logo-preview-wrap" hidden>
      <img class="admin-sponsor-logo" id="sponsor-logo-preview" alt="Current sponsor logo">
      <p class="muted" id="sponsor-logo-source"></p>
    </div>
    <label>Logo <input type="file" name="logo" id="sponsor-logo" accept="image/jpeg,image/png,image/webp,image/gif"></label>
    <label class="choice"><input type="checkbox" name="remove_logo" id="sponsor-remove-logo" value="1"> Remove logo</label>
    <p class="muted" id="sponsor-email"></p>
    <div class="btn-row">
      <button class="btn" type="submit">Save</button>
      <button class="btn btn-secondary" type="button" id="sponsor-dialog-close">Cancel</button>
    </div>
  </form>
</dialog>
<script src="<?= e(asset('js/admin-sponsors.js')) ?>"></script>
