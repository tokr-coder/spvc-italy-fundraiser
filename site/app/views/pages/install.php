<h1>Install the fundraiser</h1>
<p>Create <code>config.php</code> first, then enter the setup token from that file.</p>
<form class="stack" method="post">
  <?= App\Csrf::field() ?>
  <label>Setup token <input name="setup_token" required></label>
  <label>Admin name <input name="name" value="Administrator" required></label>
  <label>Admin email <input type="email" name="email" required></label>
  <label>Admin password <input type="password" name="password" minlength="10" required></label>
  <button class="btn" type="submit">Install</button>
</form>
