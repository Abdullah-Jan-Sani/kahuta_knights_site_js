<section class="hero">
  <img src="/static/images/logo.jpg" alt="" class="hero-watermark" aria-hidden="true">
  <div class="hero-content">
    <p class="hero-eyebrow">Kahuta &nbsp;·&nbsp; Punjab &nbsp;·&nbsp; Pakistan</p>
    <h1 class="hero-title">KAHUTA<br><em>KNIGHTS</em></h1>
    <p class="hero-motto">STRENGTH &nbsp;◆&nbsp; HONOR &nbsp;◆&nbsp; VICTORY</p>
    <div class="hero-actions">
      <a href="/register" class="btn btn-primary">Join The Team</a>
      <a href="/events" class="btn btn-ghost">See Upcoming Events</a>
    </div>
  </div>
  <div class="scroll-cue" aria-hidden="true"><span></span></div>
</section>

<?php if ($nearest_tournament && $nearest_tournament['event_type'] === 'tournament'): ?>
<section class="tournament-countdown" id="tournament-countdown" data-countdown="<?= h($tournament_countdown_iso) ?>">
  <div class="countdown-topline">
    <span class="countdown-kicker">Next Big Tournament</span>
    <span class="countdown-status" id="countdown-status">UPCOMING</span>
  </div>
  <h2><?= h($nearest_tournament['title']) ?></h2>
  <div class="countdown-grid" id="countdown-grid" aria-live="polite">
    <div class="countdown-unit"><strong id="countdown-days">00</strong><span>DAYS</span></div>
    <div class="countdown-separator">:</div>
    <div class="countdown-unit"><strong id="countdown-hours">00</strong><span>HOURS</span></div>
    <div class="countdown-separator">:</div>
    <div class="countdown-unit"><strong id="countdown-minutes">00</strong><span>MINUTES</span></div>
    <div class="countdown-separator">:</div>
    <div class="countdown-unit"><strong id="countdown-seconds">00</strong><span>SECONDS</span></div>
  </div>
  <p class="countdown-venue">📍 <?= h($nearest_tournament['location']) ?></p>
  <a href="/register-event" class="btn btn-primary countdown-register">Register for Tournament</a>
</section>
<script>
  (function () {
    const countdown = document.getElementById('tournament-countdown');
    if (!countdown || !countdown.dataset.countdown) return;
    const target = new Date(countdown.dataset.countdown).getTime();
    if (!Number.isFinite(target)) return;
    const ids = ['countdown-days','countdown-hours','countdown-minutes','countdown-seconds'];
    const fields = Object.fromEntries(ids.map(id => [id, document.getElementById(id)]));
    let timer;
    function update() {
      const remaining = target - Date.now();
      if (remaining <= 0) {
        document.getElementById('countdown-grid').innerHTML = '<div class="countdown-live">TOURNAMENT LIVE NOW</div>';
        document.getElementById('countdown-status').textContent = 'LIVE';
        clearInterval(timer);
        return;
      }
      const total = Math.floor(remaining / 1000);
      fields['countdown-days'].textContent = String(Math.floor(total / 86400)).padStart(2, '0');
      fields['countdown-hours'].textContent = String(Math.floor(total % 86400 / 3600)).padStart(2, '0');
      fields['countdown-minutes'].textContent = String(Math.floor(total % 3600 / 60)).padStart(2, '0');
      fields['countdown-seconds'].textContent = String(total % 60).padStart(2, '0');
    }
    update();
    if (target > Date.now()) timer = setInterval(update, 1000);
  })();
</script>
<?php endif; ?>

<section class="stats-strip">
  <div class="stat"><span class="stat-num">2026</span><span class="stat-label">Founded</span></div>
  <div class="stat-divider"></div>
  <div class="stat"><span class="stat-num"><?= count($team_members) ?>+</span><span class="stat-label">Athletes</span></div>
  <div class="stat-divider"></div>
  <div class="stat"><span class="stat-num"><?= count($events) ?></span><span class="stat-label">Tournaments</span></div>
</section>

<section class="section core-team">
  <div class="section-heading"><span class="eyebrow">The Front Line</span><h2>Team Leadership</h2></div>
  <div class="core-grid">
    <?php foreach ($core_members as $member): ?>
    <div class="core-card">
      <div class="core-photo">
        <?php if (!empty($member['photo_filename'])): ?>
          <img src="/static/images/members/<?= h($member['photo_filename']) ?>" alt="<?= h($member['name']) ?>">
        <?php else: ?><span><?= h($member['initials']) ?></span><?php endif; ?>
      </div>
      <h3><?= h($member['name']) ?></h3>
      <p class="core-role"><?= h($member['role']) ?></p>
      <p class="core-bio"><?= h($member['bio']) ?></p>
    </div>
    <?php endforeach; ?>
  </div>
  <?php if (isAdmin()): ?>
  <div class="admin-access-buttons"><a href="/admin/events" class="btn btn-primary">Admin Panel</a></div>
  <?php else: ?>
  <div class="admin-access-buttons"><a href="/admin/access?target=events" class="btn btn-primary">Admin Panel</a></div>
  <?php endif; ?>
</section>
