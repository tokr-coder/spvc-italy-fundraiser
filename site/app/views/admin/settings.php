<h1>Settings</h1>
<form class="card stack" method="post">
  <?= App\Csrf::field() ?>
  <label>Fundraising goal CAD <input name="goal" value="<?= e((string) ((int) $goal / 100)) ?>"></label>
  <label>Contact email <input name="email" value="<?= e($email) ?>"></label>
  <label>Facebook URL <input name="facebook" value="<?= e($facebook) ?>"></label>
  <label>Instagram URL <input name="instagram" value="<?= e($instagram) ?>"></label>
  <label>Original upload retention days <input name="retention" value="<?= e($retention) ?>"></label>
  <button class="btn" type="submit">Save settings</button>
</form>
<p>Stripe keys, database credentials, and the OpenRouter key stay in <code>config.php</code> on the server.</p>
