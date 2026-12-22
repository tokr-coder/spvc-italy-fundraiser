<h1>Journey</h1>
<?php if ($route): ?>
<form class="card stack" method="post">
  <?= App\Csrf::field() ?>
  <input type="hidden" name="action" value="route">
  <label>Name <input name="name" value="<?= e($route['name']) ?>"></label>
  <label>Origin <input name="origin_label" value="<?= e($route['origin_label']) ?>"></label>
  <label>Destination <input name="destination_label" value="<?= e($route['destination_label']) ?>"></label>
  <label>Total km <input name="total_km" value="<?= e($route['total_km']) ?>"></label>
  <button class="btn" type="submit">Save route</button>
</form>
<?php endif; ?>
<h2>Segments</h2>
<?php foreach ($segments as $segment): ?>
  <form class="card stack" method="post">
    <?= App\Csrf::field() ?>
    <input type="hidden" name="action" value="segment">
    <input type="hidden" name="id" value="<?= (int) $segment['id'] ?>">
    <label>Title <input name="title" value="<?= e($segment['title']) ?>"></label>
    <label>Description <textarea name="description"><?= e($segment['description']) ?></textarea></label>
    <label>Start km <input name="start_km" value="<?= e($segment['start_km']) ?>"></label>
    <label>End km <input name="end_km" value="<?= e($segment['end_km']) ?>"></label>
    <label>Sponsorship CAD <input name="sponsorship" value="<?= e((string) ($segment['sponsorship_cents'] / 100)) ?>"></label>
    <label>Sort <input name="sort_order" value="<?= (int) $segment['sort_order'] ?>"></label>
    <p>Status: <?= e($segment['status']) ?></p>
    <button class="btn" type="submit">Save segment</button>
  </form>
<?php endforeach; ?>
<form class="card stack" method="post">
  <?= App\Csrf::field() ?>
  <input type="hidden" name="action" value="segment">
  <h3>Add segment</h3>
  <label>Title <input name="title" required></label>
  <label>Description <textarea name="description"></textarea></label>
  <label>Start km <input name="start_km" value="0"></label>
  <label>End km <input name="end_km" value="0"></label>
  <label>Sponsorship CAD <input name="sponsorship" value="100"></label>
  <label>Sort <input name="sort_order" value="10"></label>
  <button class="btn" type="submit">Add segment</button>
</form>
<h2>Milestones</h2>
<?php foreach ($milestones as $milestone): ?>
  <form class="card stack" method="post">
    <?= App\Csrf::field() ?>
    <input type="hidden" name="action" value="milestone">
    <input type="hidden" name="id" value="<?= (int) $milestone['id'] ?>">
    <label>Title <input name="title" value="<?= e($milestone['title']) ?>"></label>
    <label>Description <textarea name="description"><?= e($milestone['description']) ?></textarea></label>
    <label>Km <input name="km_mark" value="<?= e($milestone['km_mark']) ?>"></label>
    <label>Unlock CAD <input name="unlock" value="<?= e((string) ($milestone['unlock_cents'] / 100)) ?>"></label>
    <label>Sort <input name="sort_order" value="<?= (int) $milestone['sort_order'] ?>"></label>
    <label><input type="checkbox" name="is_completed" value="1" <?= $milestone['is_completed'] ? 'checked' : '' ?>> Completed</label>
    <button class="btn" type="submit">Save milestone</button>
  </form>
<?php endforeach; ?>
<form class="card stack" method="post">
  <?= App\Csrf::field() ?>
  <input type="hidden" name="action" value="update">
  <h2>Add update</h2>
  <label>Title <input name="title" required></label>
  <label>Body <textarea name="body" required></textarea></label>
  <label>Media URL <input name="media_url"></label>
  <label>Media type <select name="media_type"><option value="none">None</option><option value="photo">Photo</option><option value="video">Video</option></select></label>
  <label>Milestone ID <input name="milestone_id"></label>
  <label>Segment ID <input name="segment_id"></label>
  <label><input type="checkbox" name="is_published" value="1" checked> Published</label>
  <button class="btn" type="submit">Add update</button>
</form>
