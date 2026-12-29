<section class="page-hero">
  <div class="wrap split">
    <div>
      <p class="kicker">SPVC U17 Yellow</p>
      <h1><?= e($page['title']) ?></h1>
      <p class="lede"><?= nl2br(e($page['body'])) ?></p>
      <p>Email: <a href="mailto:<?= e(public_contact_email()) ?>"><?= e(public_contact_email()) ?></a></p>
      <?php if ($fb = setting('social_facebook')): ?><p><a href="<?= e($fb) ?>">Facebook</a></p><?php endif; ?>
      <?php if ($ig = setting('social_instagram')): ?><p><a href="<?= e($ig) ?>">Instagram</a></p><?php endif; ?>
    </div>
    <form class="card stack" method="post" action="/contact">
      <?= App\Csrf::field() ?>
      <label>Name <input name="name" required></label>
      <label>Email <input type="email" name="email" required></label>
      <label>Subject <input name="subject" required></label>
      <label>Message <textarea name="body" rows="5" required></textarea></label>
      <button class="btn" type="submit">Send message</button>
    </form>
  </div>
</section>
