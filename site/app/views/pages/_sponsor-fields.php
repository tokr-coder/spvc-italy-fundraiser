<?php $draft = $draft ?? []; ?>
<label>Public name or business <input name="display_name" required value="<?= e((string) ($draft['display_name'] ?? '')) ?>"></label>
<label>Contact name <input name="contact_name" value="<?= e((string) ($draft['contact_name'] ?? '')) ?>"></label>
<label>Email <input type="email" name="email" required value="<?= e((string) ($draft['email'] ?? '')) ?>"></label>
<label>Phone <input name="phone" value="<?= e((string) ($draft['phone'] ?? '')) ?>"></label>
<label>Website <input type="url" name="website_url" placeholder="https://" value="<?= e((string) ($draft['website_url'] ?? '')) ?>"></label>
<?php if (($mode ?? '') === 'text'): ?>
  <?php require APP_ROOT . '/views/pages/_logo-field.php'; ?>
<?php else: ?>
  <p class="muted">If you show your name publicly, the photo or logo uploaded for this tile is also used as your sponsor logo.</p>
<?php endif; ?>
<label class="choice"><input type="checkbox" name="is_public" value="1" <?= !empty($draft['is_public']) ? 'checked' : '' ?>> Show my name publicly on the mosaic</label>
<label class="choice"><input type="checkbox" name="consent" value="1" required <?= !empty($draft['consent']) ? 'checked' : '' ?>> I confirm I have the right to share this content, including any photo of a minor, and I understand it will be reviewed before it appears.</label>
<p>Payment is confirmed separately from publication. After payment, the tile appears on the public flag unless moderation flags it for review.</p>
