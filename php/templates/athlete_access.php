<section class="page-hero athlete-portal-hero">
  <span class="eyebrow">Kahuta Knights / Athlete portal</span>
  <h1>Athlete sign in</h1>
  <p>Sign in with the username and password provided by your admin.</p>
</section>
<section class="athlete-portal-section">
  <?php foreach (flashes() as [$category, $message]): ?><div class="flash <?= h($category) ?>"><?= h($message) ?></div><?php endforeach; ?>
  <div class="athlete-portal-card">
    <div class="athlete-portal-mark" aria-hidden="true">KK</div>
    <span class="athlete-section-eyebrow">Secure access</span>
    <h2>Your profile. Your story.</h2>
    <p>Enter the athlete login credentials assigned to you by Kahuta Knights.</p>
    <form class="athlete-portal-form" action="/athlete/access" method="POST">
      <?= csrfField() ?>
      <label for="athlete-username">Username</label>
      <input id="athlete-username" type="text" name="username" autocomplete="username" minlength="3" maxlength="32" required placeholder="Your athlete username">
      <label for="athlete-password">Password</label>
      <input id="athlete-password" type="password" name="password" autocomplete="current-password" required placeholder="Your password">
      <button class="submit-btn" type="submit">Sign in <span aria-hidden="true">→</span></button>
    </form>
    <p class="athlete-portal-footnote">Your admin creates or resets your login. Contact them if you have not received your credentials or can’t sign in.</p>
    <a class="athlete-portal-back" href="/team">Back to the team</a>
  </div>
</section>
