<section class="page-hero">
  <h1>Events</h1><p>Tournaments, trials, and training camps on the Kahuta Knights calendar.</p>
  <?php if ($is_admin): ?><p><a href="/admin/events">Manage Events</a></p><?php endif; ?>
</section>
<?php if ($nearest_tournament): ?>
<section class="section">
  <div class="registration-panel">
    <div class="registration-panel-info">
      <span class="status-badge status-upcoming">Registration Open</span>
      <h2><?= h($nearest_tournament['title']) ?></h2>
      <p class="timeline-location">📍 <?= h($nearest_tournament['location']) ?> · <?= h($nearest_tournament['day']) ?> <?= h($nearest_tournament['month']) ?> <?= h($nearest_tournament['year']) ?></p>
      <p><?= h($nearest_tournament['description']) ?></p>
    </div>
    <div class="registration-panel-action"><a href="/register-event" class="btn btn-primary">Register for Tournament</a></div>
  </div>
</section>
<?php endif; ?>
<section class="section"><div class="timeline">
<?php foreach ($events as $index => $event): ?>
  <div class="timeline-item <?= ($event['status'] ?? '') === 'Completed' ? 'is-past' : '' ?>">
    <div class="timeline-date"><span class="date-day"><?= h($event['day']) ?></span><span class="date-month"><?= h($event['month']) ?> <?= h($event['year']) ?></span></div>
    <div class="timeline-connector"></div>
    <div class="timeline-card">
      <span class="status-badge <?= ($event['status'] ?? '') === 'Completed' ? 'status-past' : 'status-upcoming' ?>"><?= h($event['status']) ?></span>
      <h3><?= h($event['title']) ?></h3>
      <p class="timeline-location">📍 <?= h($event['location']) ?></p>
      <p><?= h($event['description']) ?></p>
      <div class="event-actions">
        <?php if (!empty($event['poster_filename'])): ?><a class="btn btn-ghost" href="/static/uploads/<?= h($event['poster_filename']) ?>" target="_blank" rel="noopener">View Poster</a><?php endif; ?>
        <?php if (($event['event_type'] ?? '') === 'tournament' && ($event['status'] ?? '') === 'Upcoming'): ?>
          <a href="/register-event" class="btn btn-primary">Register Now</a>
        <?php endif; ?>
      </div>
      <?php if (($event['event_type'] ?? '') === 'super_fight'): ?>
        <?php $links = $event['video_links'] ?? []; ?>
        <div class="event-actions">
          <?php if (!empty($links['youtube'])): ?><a class="btn btn-ghost" href="<?= h($links['youtube']) ?>" target="_blank">YouTube</a><?php endif; ?>
          <?php if (!empty($links['tiktok'])): ?><a class="btn btn-ghost" href="<?= h($links['tiktok']) ?>" target="_blank">TikTok</a><?php endif; ?>
          <?php if (!empty($links['instagram'])): ?><a class="btn btn-ghost" href="<?= h($links['instagram']) ?>" target="_blank">Instagram</a><?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>
</div></section>
