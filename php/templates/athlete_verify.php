<section class="page-hero athlete-portal-hero">
  <span class="eyebrow">Kahuta Knights / Athlete portal</span>
  <h1>Confirm sign in</h1>
  <p>Your private link is ready. Confirm below to open your athlete dashboard.</p>
</section>
<section class="athlete-portal-section">
  <div class="athlete-portal-card athlete-verify-card">
    <div class="athlete-portal-mark" aria-hidden="true">✓</div>
    <span class="athlete-section-eyebrow">One-time secure link</span>
    <h2>Continue to your profile</h2>
    <p>This confirmation protects your link from being consumed automatically by email security scanners.</p>
    <form class="athlete-portal-form" action="/athlete/verify" method="POST">
      <?= csrfField() ?>
      <input type="hidden" name="token" value="<?= h($token) ?>">
      <button class="submit-btn" type="submit">Open athlete dashboard <span aria-hidden="true">→</span></button>
    </form>
    <a class="athlete-portal-back" href="/athlete/access">Request another link</a>
  </div>
</section>
