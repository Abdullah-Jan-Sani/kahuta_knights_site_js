<section class="page-hero athlete-portal-hero">
  <span class="eyebrow">Kahuta Knights / Athlete portal</span>
  <h1>My athlete profile</h1>
  <p>Signed in as <?= h($profile['name']) ?>. Update your profile details; admins manage your account credentials and rankings.</p>
</section>
<section class="athlete-portal-section athlete-edit-section">
  <?php foreach (flashes() as [$category, $message]): ?><div class="flash <?= h($category) ?>"><?= h($message) ?></div><?php endforeach; ?>
  <div class="athlete-edit-toolbar">
    <a class="btn btn-ghost" href="/athlete/<?= rawurlencode($profile['slug']) ?>">View public profile</a>
    <form action="/athlete/logout" method="POST"><?= csrfField() ?><button type="submit" class="btn btn-ghost">Sign out</button></form>
  </div>
  <form class="athlete-portal-card athlete-edit-card" action="/athlete/edit" method="POST">
    <?= csrfField() ?>
    <div>
      <span class="athlete-section-eyebrow">Profile details</span>
      <h2>Keep your profile current</h2>
      <p class="athlete-edit-notice">Update your record, style, competition history, placements, and highlights. Your username, password, and rankings remain managed by admins.</p>
    </div>
    <label for="athlete-wins">Wins</label>
    <input id="athlete-wins" type="number" name="wins" min="0" max="10000" value="<?= $profile['wins'] === null ? '' : h($profile['wins']) ?>" placeholder="Not recorded">

    <label for="athlete-losses">Losses</label>
    <input id="athlete-losses" type="number" name="losses" min="0" max="10000" value="<?= $profile['losses'] === null ? '' : h($profile['losses']) ?>" placeholder="Not recorded">

    <label for="preferred-style">Preferred armwrestling style</label>
    <select id="preferred-style" name="preferred_style">
      <?php foreach (['' => 'Not recorded', 'Hook' => 'Hook', 'Top Roll' => 'Top Roll', 'Press' => 'Press', 'Other' => 'Other'] as $value => $label): ?>
        <option value="<?= h($value) ?>" <?= $edit_values['preferred_style'] === $value ? 'selected' : '' ?>><?= h($label) ?></option>
      <?php endforeach; ?>
    </select>

    <label for="weight-history">Weight-class history <span class="field-help">One class per line, up to 20 entries.</span></label>
    <textarea id="weight-history" name="weight_class_history" rows="5" maxlength="2000" placeholder="Example: -80kg Class"><?= h(implode("\n", $edit_values['weight_class_history'])) ?></textarea>

    <label for="athlete-placements">Past placements <span class="field-help">One event and placement per line.</span></label>
    <textarea id="athlete-placements" name="placements" rows="4" maxlength="16000" placeholder="Example: Regional Championship - 1st place"><?= h(implode("\n", $profile['placements'])) ?></textarea>

    <label for="athlete-highlights">Highlight links <span class="field-help">One per line in this format: Match name | https://video-link</span></label>
    <textarea id="athlete-highlights" name="highlights" rows="6" maxlength="32000" placeholder="Regional final | https://example.com/video"><?php foreach ($edit_values['highlights'] as $highlight): ?><?= h(($highlight['label'] ?? 'Highlight') . ' | ' . ($highlight['url'] ?? '')) . "\n" ?><?php endforeach; ?></textarea>

    <button class="submit-btn" type="submit">Save my profile <span aria-hidden="true">→</span></button>
  </form>
</section>
