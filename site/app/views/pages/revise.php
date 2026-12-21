<section class="section">
  <div class="wrap card">
    <h1>Revise your tile</h1>
    <p><?= e($submission['revision_notes']) ?></p>
    <form class="stack" method="post" enctype="multipart/form-data">
      <?= App\Csrf::field() ?>
      <input type="hidden" name="type" value="<?= e($submission['submission_type']) ?>">
      <?php if ($submission['submission_type'] === 'text'): ?>
        <label>Name <input name="headline"></label>
        <label>Organization <input name="organization"></label>
        <label>Message <textarea name="message"></textarea></label>
        <label>Dedication <input name="dedication"></label>
      <?php else: ?>
        <label>Replacement image <input type="file" name="image" accept="image/*" required></label>
      <?php endif; ?>
      <label><input type="checkbox" name="consent" value="1" required> I confirm this revised content can be reviewed for publication.</label>
      <input type="hidden" name="display_name" value="revision">
      <input type="hidden" name="email" value="revision@example.com">
      <button class="btn" type="submit">Submit revision</button>
    </form>
  </div>
</section>
