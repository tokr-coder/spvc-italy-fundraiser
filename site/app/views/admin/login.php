<h1>Administrator sign in</h1>
<form class="stack" method="post" action="/admin/login">
  <?= App\Csrf::field() ?>
  <label>Email <input type="email" name="email" required></label>
  <label>Password <input type="password" name="password" required></label>
  <button class="btn" type="submit">Sign in</button>
</form>
