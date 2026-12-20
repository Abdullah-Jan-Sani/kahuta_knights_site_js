<section class="page-hero athlete-portal-hero">
  <span class="eyebrow">Kahuta Knights / Athlete portal</span>
  <h1>Athlete sign in</h1>
  <p>Get a private, one-time sign-in link to update your profile.</p>
</section>
<section class="athlete-portal-section">
  <?php foreach (flashes() as [$category, $message]): ?><div class="flash <?= h($category) ?>"><?= h($message) ?></div><?php endforeach; ?>
  <div class="athlete-portal-card">
    <div class="athlete-portal-mark" aria-hidden="true">KK</div>
    <span class="athlete-section-eyebrow">Secure access</span>
    <h2>Your profile. Your story.</h2>
    <p>Enter the email address linked to your athlete account. We’ll send a sign-in link if it matches an account.</p>
    <form class="athlete-portal-form" action="/athlete/access" method="POST">
      <?= csrfField() ?>
      <label for="athlete-email">Account email</label>
      <input id="athlete-email" type="email" name="email" autocomplete="email" maxlength="254" required placeholder="you@example.com">
      <button class="submit-btn" type="submit">Email me a sign-in link <span aria-hidden="true">→</span></button>
    </form>
    <p class="athlete-portal-footnote">Links expire after 15 minutes and can only be used once. Ask an admin to connect your email if you don’t have an athlete account yet.</p>
    <a class="athlete-portal-back" href="/team">Back to the team</a>
  </div>
</section>
