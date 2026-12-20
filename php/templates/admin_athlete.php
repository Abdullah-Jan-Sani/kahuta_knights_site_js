<section class="page-hero admin-page-hero">
  <h1>Edit Athlete Profile</h1><p><?= h($profile['name']) ?> · Assign an account email to enable secure athlete self-service.</p>
  <div class="admin-nav-buttons"><a href="/admin/rankings" class="btn btn-ghost">Manage Rankings</a><a href="/admin/event_registration" class="btn btn-ghost">Event Registrations</a></div>
  <form action="/admin/logout" method="POST" class="admin-logout-form"><?= csrfField() ?><button type="submit" class="admin-logout-btn">Log out</button></form>
</section>
<section class="section admin-section athlete-admin-section">
  <?php foreach (flashes() as [$category, $message]): ?><div class="flash <?= h($category) ?>"><?= h($message) ?></div><?php endforeach; ?>
  <form class="form-card" action="/admin/athlete" method="POST">
    <?= csrfField() ?><input type="hidden" name="slug" value="<?= h($profile['slug']) ?>">
    <label>Athlete account email <span class="field-help">Assign a unique email so this athlete can request a private sign-in link.</span>
      <input type="email" name="account_email" maxlength="254" value="<?= h(athleteAccountEmail($profile['slug'])) ?>" placeholder="athlete@example.com">
    </label>
    <label>Wins <input type="number" name="wins" min="0" max="10000" value="<?= $profile['wins'] === null ? '' : h($profile['wins']) ?>" placeholder="Not recorded"></label>
    <label>Losses <input type="number" name="losses" min="0" max="10000" value="<?= $profile['losses'] === null ? '' : h($profile['losses']) ?>" placeholder="Not recorded"></label>
    <label>Preferred style
      <select name="preferred_style">
        <?php foreach (['' => 'Not recorded', 'Hook' => 'Hook', 'Top Roll' => 'Top Roll', 'Press' => 'Press', 'Other' => 'Other'] as $value => $label): ?>
          <option value="<?= h($value) ?>" <?= $profile['preferred_style'] === $value ? 'selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Weight class history <span class="field-help">One verified weight class per line.</span>
      <textarea name="weight_class_history" rows="4"><?= h(implode("\n", $profile['weight_class_history'])) ?></textarea>
    </label>
    <label>Past placements <span class="field-help">One event and placement per line.</span>
      <textarea name="placements" rows="4"><?= h(implode("\n", $profile['placements'])) ?></textarea>
    </label>
    <label>Highlights <span class="field-help">One per line: Label | https://video-link</span>
      <textarea name="highlights" rows="5"><?php foreach ($profile['highlights'] as $highlight): ?><?= h(($highlight['label'] ?? 'Highlight') . ' | ' . ($highlight['url'] ?? '')) . "\n" ?><?php endforeach; ?></textarea>
    </label>
    <button class="submit-btn" type="submit">Save Athlete Profile</button>
  </form>
</section>
