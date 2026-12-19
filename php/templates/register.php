<section class="page-hero"><h1><?= h($page_title) ?></h1><p><?= h($page_description) ?></p></section>
<section class="section register-section"><div class="form-card">
<?php foreach (flashes() as [$category, $message]): ?><div class="flash <?= h($category) ?>"><?= h($message) ?></div><?php endforeach; ?>
<?php if (($form_type === 'event') && ($registration_closed ?? false)): ?>
  <div class="registration-closed-notice">
    <h3>Online Registration Closed</h3>
    <p>Online registration ended on <strong><?= h($registration_deadline) ?></strong>.</p>
    <p>On-spot entry fee: <strong>Rs. <?= h($onspot_fee) ?></strong>.</p>
    <p><a href="https://wa.me/923448583226" target="_blank" rel="noopener noreferrer">WhatsApp 0344 8583226</a></p>
  </div>
<?php else: ?>
  <?php if (($form_type === 'event') && !empty($registration_deadline)): ?><div class="deadline-notice">Online registration closes on <strong><?= h($registration_deadline) ?></strong>.</div><?php endif; ?>
  <form action="/submit" method="POST" enctype="multipart/form-data">
    <?= csrfField() ?>
    <input type="hidden" name="form_type" value="<?= h($form_type) ?>">
    <div class="form-row">
      <div class="form-group"><label for="full_name">Full Name *</label><input id="full_name" name="full_name" required></div>
      <div class="form-group"><label for="phone">Phone *</label><input id="phone" name="phone" required></div>
    </div>
    <?php if ($form_type === 'team'): ?>
    <div class="form-row"><div class="form-group"><label for="email">Email *</label><input id="email" type="email" name="email" required></div></div>
    <?php endif; ?>
    <div class="form-row">
      <div class="form-group"><label for="age">Age</label><input id="age" type="number" name="age" min="1"></div>
      <div class="form-group"><label for="weight">Weight (kg)</label><input id="weight" type="number" name="weight" min="1" step="0.1"></div>
    </div>
    <?php if ($form_type === 'event'): ?>
    <div class="form-row">
      <div class="form-group"><label for="team_name">Team Name *</label><input id="team_name" name="team_name" required></div>
      <div class="form-group"><label for="email">Email *</label><input id="email" type="email" name="email" required></div>
    </div>
    <div class="acc-details"><strong>ACCOUNT DETAILS: EasyPaisa</strong><br>0344 8583226 (ABDULLAH JAN SANI)</div>
    <div class="form-group full-width">
      <label for="screenshot">Attach Registration Fee Screenshot *</label>
      <input type="file" id="screenshot" name="screenshot" accept=".pdf,.doc,.docx,.xls,.csv,.jpg,.jpeg,.png,.gif" required>
    </div>
    <?php endif; ?>
    <button type="submit" class="submit-btn"><?= h($submit_label) ?></button>
    <p class="contact-line">For more details: <a href="https://wa.me/923448583226" target="_blank" rel="noopener noreferrer">WhatsApp 0344 8583226</a></p>
  </form>
<?php endif; ?>
</div></section>
