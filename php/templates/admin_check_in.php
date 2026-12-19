<section class="page-hero admin-page-hero">
  <h1>Event Check-In & Weigh-In</h1><p>Verify the approved pass, then record desk check-in and weigh-in details.</p>
  <div class="admin-nav-buttons"><a href="/admin/event_registration" class="btn btn-ghost">Event Registrations</a></div>
</section>
<section class="section admin-section">
  <?php foreach (flashes() as [$category, $message]): ?><div class="flash <?= h($category) ?>"><?= h($message) ?></div><?php endforeach; ?>
  <?php if (!$registration): ?>
    <div class="form-card"><p>Approved registration not found for this pass.</p><a class="btn btn-ghost" href="/admin/event_registration">Return to registrations</a></div>
  <?php else: ?>
    <div class="form-card check-in-card">
      <h2><?= h($registration['Full Name'] ?? '') ?></h2>
      <p><strong>Event:</strong> <?= h($registration['Event Title'] ?? '') ?></p>
      <p><strong>Team:</strong> <?= h($registration['Team Name'] ?? 'Not provided') ?></p>
      <p><strong>Registration weight:</strong> <?= h($registration['Weight'] ?? '') ?> kg</p>
      <p><strong>Check-in status:</strong> <?= !empty($registration['Checked In']) ? 'Checked in at ' . h($registration['Checked In']) : 'Not checked in' ?></p>
      <form action="/admin/check-in" method="POST">
        <?= csrfField() ?><input type="hidden" name="pass_id" value="<?= h($registration['Pass ID'] ?? '') ?>">
        <label>Weigh-in weight (kg)
          <input type="number" name="weigh_in_weight" min="1" max="500" step="0.01" value="<?= h($registration['Weigh-in Weight'] ?? '') ?>" placeholder="Optional">
        </label>
        <label>Weigh-in notes
          <textarea name="weigh_in_notes" rows="3"><?= h($registration['Weigh-in Notes'] ?? '') ?></textarea>
        </label>
        <button class="submit-btn" type="submit">Save Check-In & Weigh-In</button>
      </form>
    </div>
  <?php endif; ?>
</section>
