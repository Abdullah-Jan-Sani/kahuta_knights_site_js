<section class="page-hero"><h1>Admin Access</h1><p>Enter the admin password to continue.</p></section>
<section class="section register-section"><div class="form-card admin-access-card">
<?php foreach (flashes() as [$category, $message]): ?><div class="flash <?= h($category) ?>"><?= h($message) ?></div><?php endforeach; ?>
<form action="/admin/access" method="POST">
  <?= csrfField() ?>
  <input type="hidden" name="target" value="<?= h($target) ?>">
  <div class="form-row"><div class="form-group"><label for="password">Admin Password</label><input type="password" id="password" name="password" required></div></div>
  <button type="submit" class="submit-btn">Continue</button>
</form>
</div></section>
