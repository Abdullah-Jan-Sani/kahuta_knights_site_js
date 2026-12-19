<section class="page-hero">
  <h1><?= h($profile['name']) ?></h1>
  <p>Athlete profile, current rankings, competition record, and highlights.</p>
</section>
<section class="section athlete-profile-section">
  <div class="athlete-profile-card">
    <?php if (!empty($profile['photo_filename'])): ?>
      <img class="athlete-profile-photo" src="/static/images/members/<?= h($profile['photo_filename']) ?>" alt="<?= h($profile['name']) ?>">
    <?php else: ?>
      <div class="athlete-profile-photo athlete-profile-placeholder" aria-hidden="true"><?= h(strtoupper(substr($profile['name'], 0, 1))) ?></div>
    <?php endif; ?>
    <div class="athlete-profile-summary">
      <h2><?= h($profile['name']) ?></h2>
      <p><strong>Current weight class:</strong> <?= h($profile['current_weight_class'] ?: 'Not recorded') ?></p>
      <p><strong>Preferred style:</strong> <?= h($profile['preferred_style'] ?: 'Not recorded') ?></p>
      <div class="athlete-record">
        <span><strong><?= $profile['wins'] === null ? 'Not recorded' : h($profile['wins']) ?></strong> Wins</span>
        <span><strong><?= $profile['losses'] === null ? 'Not recorded' : h($profile['losses']) ?></strong> Losses</span>
      </div>
      <?php if (isAdmin()): ?><a class="btn btn-ghost" href="/admin/athlete?slug=<?= rawurlencode($profile['slug']) ?>">Edit profile details</a><?php endif; ?>
    </div>
  </div>

  <div class="athlete-profile-grid">
    <article class="form-card">
      <h2>Current Rankings</h2>
      <?php if ($profile['rankings']): ?>
        <ul class="profile-list">
          <?php foreach ($profile['rankings'] as $ranking): ?>
            <li><?= h($ranking['hand']) ?> arm · <?= h($ranking['weight_class']) ?> · Rank <?= h($ranking['rank']) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?><p>Not currently listed in the published rankings.</p><?php endif; ?>
    </article>
    <article class="form-card">
      <h2>Weight Class History</h2>
      <?php if ($profile['weight_class_history']): ?><ul class="profile-list"><?php foreach ($profile['weight_class_history'] as $item): ?><li><?= h($item) ?></li><?php endforeach; ?></ul>
      <?php else: ?><p>Not recorded.</p><?php endif; ?>
    </article>
    <article class="form-card">
      <h2>Past Placements</h2>
      <?php if ($profile['placements']): ?><ul class="profile-list"><?php foreach ($profile['placements'] as $item): ?><li><?= h($item) ?></li><?php endforeach; ?></ul>
      <?php else: ?><p>Not recorded.</p><?php endif; ?>
    </article>
    <article class="form-card">
      <h2>Highlights</h2>
      <?php if ($profile['highlights']): ?><ul class="profile-list"><?php foreach ($profile['highlights'] as $highlight): ?>
        <li><a href="<?= h($highlight['url']) ?>" target="_blank" rel="noopener noreferrer"><?= h($highlight['label'] ?? 'Watch highlight') ?></a></li>
      <?php endforeach; ?></ul><?php else: ?><p>No highlights have been added.</p><?php endif; ?>
    </article>
  </div>
</section>
