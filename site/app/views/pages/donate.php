<section class="page-hero">
  <div class="wrap split">
    <div>
      <p class="kicker">Trip fund</p>
      <h1>Donate</h1>
      <p class="lede">Every confirmed payment counts toward the fundraising total, including mosaic tiles that are still waiting for content review.</p>
      <p><?= e(money((int) $fund['raised_cents'])) ?> raised of <?= e(money((int) $fund['goal_cents'])) ?>.</p>
    </div>
    <form class="card stack" method="post" action="/checkout/donate" enctype="multipart/form-data">
      <?= App\Csrf::field() ?>
      <label>Amount (CAD) <input type="number" min="5" step="1" name="amount" value="25" required></label>
      <label>Name <input name="display_name" required></label>
      <label>Email <input type="email" name="email" required></label>
      <label class="choice"><input type="checkbox" name="is_public" value="1"> Show my name publicly</label>
      <?php require APP_ROOT . '/views/pages/_logo-field.php'; ?>
      <button class="btn" type="submit">Continue to payment</button>
    </form>
  </div>
</section>
