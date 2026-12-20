<?php foreach (flashes() as [$category, $message]): ?><div class="flash <?= h($category) ?>"><?= h($message) ?></div><?php endforeach; ?>
<section class="page-hero"><h1>Team Members</h1><p>The full Kahuta Knights roster.</p></section>
<section class="section">
  <div class="team-section-heading"><h2>Core Leadership</h2></div>
  <div class="team-grid">
    <?php foreach ($core_members as $member): ?>
    <div class="team-card">
      <div class="team-photo"><img src="/static/images/members/<?= h($member['photo_filename']) ?>" alt="<?= h($member['name']) ?>"></div>
      <h3><?= h($member['name']) ?></h3><p class="team-weight"><?= h($member['role']) ?></p><p class="team-note"><?= h($member['bio']) ?></p>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<section class="section">
  <div class="team-section-heading"><h2>Official Members</h2></div>
  <div class="team-grid">
    <?php foreach ($team_members as $member): ?>
    <?php $athleteSlug = athleteSlug((string)$member['name']); ?>
    <div class="team-card">
      <a class="team-card-profile-link" href="/athlete/<?= rawurlencode($athleteSlug) ?>">
        <div class="team-photo">
          <?php if (!empty($member['photo_filename'])): ?>
            <img src="/static/images/members/<?= h($member['photo_filename']) ?>" alt="<?= h($member['name']) ?>">
          <?php else: ?><span><?= h($member['initials']) ?></span><?php endif; ?>
        </div>
        <h3><?= h($member['name']) ?></h3><p class="team-weight"><?= h($member['weight_class']) ?></p><p class="team-note"><?= h($member['note']) ?></p>
        <span class="profile-card-cta">View athlete profile</span>
      </a>
      <?php if (isAdmin()): ?>
        <a class="team-card-admin-edit" href="/admin/athlete?slug=<?= rawurlencode($athleteSlug) ?>">Edit profile</a>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
</section>
