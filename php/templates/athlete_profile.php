<div class="athlete-profile-page">
  <nav class="athlete-breadcrumb" aria-label="Breadcrumb">
    <a href="/team">Team</a><span aria-hidden="true">/</span><span><?= h($profile['name']) ?></span>
  </nav>

  <section class="athlete-hero">
    <div class="athlete-hero-texture" aria-hidden="true"></div>
    <div class="athlete-hero-copy">
      <div class="athlete-kicker">
        <span class="athlete-kicker-mark">KK</span>
        <span>Official Athlete Profile</span>
        <span class="athlete-kicker-line" aria-hidden="true"></span>
      </div>
      <h1><?= h($profile['name']) ?></h1>
      <p class="athlete-hero-subtitle">Armwrestler <span aria-hidden="true">/</span> Kahuta Knights</p>

      <div class="athlete-identity-tags">
        <span class="athlete-identity-tag">
          <span>WEIGHT CLASS</span>
          <strong><?= h($profile['current_weight_class'] ?: 'Not recorded') ?></strong>
        </span>
        <span class="athlete-identity-tag">
          <span>PREFERRED STYLE</span>
          <strong><?= h($profile['preferred_style'] ?: 'Not recorded') ?></strong>
        </span>
      </div>

      <div class="athlete-hero-actions">
        <a class="athlete-action-primary" href="#rankings">Explore rankings <span aria-hidden="true">↘</span></a>
        <a class="athlete-action-secondary" href="#highlights">View highlights <span aria-hidden="true">↗</span></a>
        <?php if (isAthleteAuthenticated($profile['slug'])): ?>
          <a class="athlete-admin-link" href="/athlete/edit">Edit my profile</a>
        <?php else: ?>
          <a class="athlete-admin-link" href="/athlete/access?slug=<?= rawurlencode($profile['slug']) ?>">Athlete sign in</a>
        <?php endif; ?>
        <?php if (isAdmin()): ?><a class="athlete-admin-link" href="/admin/athlete?slug=<?= rawurlencode($profile['slug']) ?>">Edit profile</a><?php endif; ?>
      </div>
    </div>

    <div class="athlete-portrait-wrap">
      <div class="athlete-portrait-halo" aria-hidden="true"></div>
      <?php if (!empty($profile['photo_filename'])): ?>
        <img class="athlete-profile-photo" src="/static/images/members/<?= h($profile['photo_filename']) ?>" alt="<?= h($profile['name']) ?>">
      <?php else: ?>
        <div class="athlete-profile-photo athlete-profile-placeholder" aria-hidden="true"><?= h(strtoupper(substr($profile['name'], 0, 1))) ?></div>
      <?php endif; ?>
      <div class="athlete-portrait-caption">
        <span class="athlete-caption-dot" aria-hidden="true"></span>
        <span>KAHUTA KNIGHTS</span>
        <span class="athlete-caption-divider" aria-hidden="true"></span>
        <span>COMPETITOR</span>
      </div>
      <div class="athlete-portrait-watermark" aria-hidden="true">KNIGHTS</div>
    </div>

    <div class="athlete-hero-footer">
      <span>STRENGTH <i aria-hidden="true">·</i> HONOR <i aria-hidden="true">·</i> VICTORY</span>
      <span><?= count($profile['rankings']) ?> published ranking<?= count($profile['rankings']) === 1 ? '' : 's' ?></span>
    </div>
  </section>

  <div class="athlete-profile-content">
    <header class="athlete-section-heading">
      <div>
        <span class="athlete-section-eyebrow">Competitor file / 01</span>
        <h2>At the table</h2>
      </div>
      <p>Verified performance and published rankings.<br>Unrecorded results are left blank—not guessed.</p>
    </header>

    <div class="athlete-stat-grid" id="record">
      <article class="athlete-stat-card">
        <span class="athlete-stat-label">CAREER WINS</span>
        <strong><?= $profile['wins'] === null ? '—' : h($profile['wins']) ?></strong>
        <span class="athlete-stat-foot"><?= $profile['wins'] === null ? 'Not recorded' : 'Official record' ?></span>
      </article>
      <article class="athlete-stat-card">
        <span class="athlete-stat-label">CAREER LOSSES</span>
        <strong><?= $profile['losses'] === null ? '—' : h($profile['losses']) ?></strong>
        <span class="athlete-stat-foot"><?= $profile['losses'] === null ? 'Not recorded' : 'Official record' ?></span>
      </article>
      <article class="athlete-stat-card athlete-stat-featured">
        <span class="athlete-stat-label">PUBLISHED RANKINGS</span>
        <strong><?= count($profile['rankings']) ?></strong>
        <span class="athlete-stat-foot"><?= count($profile['rankings']) ? 'Across left and right arm' : 'No current ranking' ?></span>
      </article>
      <article class="athlete-stat-card">
        <span class="athlete-stat-label">WEIGHT CLASSES</span>
        <strong><?= count($profile['weight_class_history']) ?: '—' ?></strong>
        <span class="athlete-stat-foot"><?= count($profile['weight_class_history']) ? 'In recorded history' : 'Not recorded' ?></span>
      </article>
    </div>

    <div class="athlete-detail-grid">
      <section class="athlete-panel athlete-ranking-panel" id="rankings">
        <div class="athlete-panel-heading">
          <span class="athlete-panel-number">01</span>
          <div><span class="athlete-section-eyebrow">The leaderboard</span><h2>Current rankings</h2></div>
        </div>
        <?php if ($profile['rankings']): ?>
          <div class="athlete-ranking-list">
            <?php foreach ($profile['rankings'] as $ranking): ?>
              <article class="athlete-ranking-row">
                <span class="athlete-ranking-hand <?= strtolower($ranking['hand']) ?>"><?= h($ranking['hand']) ?><small>ARM</small></span>
                <span class="athlete-ranking-class"><?= h($ranking['weight_class']) ?></span>
                <strong class="athlete-ranking-place"><small>RANK</small>#<?= h($ranking['rank']) ?></strong>
              </article>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="athlete-empty-state">No current published ranking for this athlete.</p>
        <?php endif; ?>
        <a class="athlete-panel-link" href="/rankings">View all rankings <span aria-hidden="true">→</span></a>
      </section>

      <section class="athlete-panel athlete-history-panel">
        <div class="athlete-panel-heading">
          <span class="athlete-panel-number">02</span>
          <div><span class="athlete-section-eyebrow">Competition history</span><h2>Weight classes</h2></div>
        </div>
        <?php if ($profile['weight_class_history']): ?>
          <div class="athlete-chip-list">
            <?php foreach ($profile['weight_class_history'] as $item): ?><span class="athlete-history-chip"><?= h($item) ?></span><?php endforeach; ?>
          </div>
        <?php else: ?><p class="athlete-empty-state">Weight class history has not been recorded.</p><?php endif; ?>
        <div class="athlete-panel-divider"></div>
        <div class="athlete-panel-heading athlete-subpanel-heading">
          <span class="athlete-panel-number">03</span>
          <div><span class="athlete-section-eyebrow">Podiums & finishes</span><h2>Past placements</h2></div>
        </div>
        <?php if ($profile['placements']): ?>
          <ul class="athlete-placement-list"><?php foreach ($profile['placements'] as $placement): ?><li><?= h($placement) ?></li><?php endforeach; ?></ul>
        <?php else: ?><p class="athlete-empty-state">No placements have been recorded yet.</p><?php endif; ?>
      </section>
    </div>

    <section class="athlete-highlights-panel" id="highlights">
      <div class="athlete-highlights-copy">
        <span class="athlete-section-eyebrow">From the table</span>
        <h2>Match highlights</h2>
        <p>Competition moments, published for the fans.</p>
      </div>
      <?php if ($profile['highlights']): ?>
        <div class="athlete-highlight-list">
          <?php foreach ($profile['highlights'] as $highlight): ?>
            <a class="athlete-highlight-link" href="<?= h($highlight['url']) ?>" target="_blank" rel="noopener noreferrer">
              <span class="athlete-highlight-play" aria-hidden="true">▶</span>
              <span><?= h($highlight['label'] ?? 'Watch highlight') ?></span>
              <span class="athlete-highlight-arrow" aria-hidden="true">↗</span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="athlete-highlight-empty"><span aria-hidden="true">▶</span><p>No highlights have been added to this profile yet.</p></div>
      <?php endif; ?>
    </section>

    <div class="athlete-profile-signoff">
      <span aria-hidden="true">KK</span>
      <p>Representing <strong>Kahuta Knights</strong><br><span>Strength · Honor · Victory</span></p>
      <a href="/team">Meet the team <span aria-hidden="true">→</span></a>
    </div>
  </div>
</div>
