<section class="athlete-portal-section">
  <?php foreach (flashes() as [$category, $message]): ?><div class="flash <?= h($category) ?>"><?= h($message) ?></div><?php endforeach; ?>
  <div class="athlete-portal-card">
    <h2>Sign in as <?= h($profile['name']) ?></h2>
    <p>Use the username and password provided by your admin.</p>
    <form class="athlete-portal-form" action="/athlete/access" method="POST">
      <?= csrfField() ?>
      <input type="hidden" name="athlete_slug" value="<?= h($profile['slug']) ?>">
      <label for="athlete-username">Username</label>
      <input id="athlete-username" type="text" name="username" autocomplete="username" minlength="3" maxlength="32" required placeholder="Your athlete username">
      <label for="athlete-password">Password</label>
      <input id="athlete-password" type="password" name="password" autocomplete="current-password" minlength="6" maxlength="72" required placeholder="Your password">
      <button class="submit-btn" type="submit">Sign in</button>
    </form>
  </div>
</section>
