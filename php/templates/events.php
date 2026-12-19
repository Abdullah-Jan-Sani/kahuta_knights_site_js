<section class="page-hero">
  <h1>Events</h1><p>Tournaments, trials, and training camps on the Kahuta Knights calendar.</p>
  <?php if ($is_admin): ?><p><a href="/admin/events">Manage Events</a></p><?php endif; ?>
</section>
<section class="section events-section">
  <div class="events-list-heading">
    <div><span class="eyebrow">On the calendar</span><h2>Events &amp; Championships</h2></div>
    <span class="events-total"><?= count($events) ?> <?= count($events) === 1 ? 'event' : 'events' ?></span>
  </div>
  <?php if (!$events): ?>
    <div class="events-empty"><h3>No events announced yet</h3><p>Check back soon for the next Kahuta Knights event.</p></div>
  <?php else: ?>
  <div class="timeline">
<?php foreach ($events as $index => $event): ?>
  <div class="timeline-item <?= ($event['status'] ?? '') === 'Completed' ? 'is-past' : '' ?>">
    <div class="timeline-date"><span class="date-day"><?= h($event['day']) ?></span><span class="date-month"><?= h($event['month']) ?></span><span class="date-year"><?= h($event['year']) ?></span></div>
    <div class="timeline-connector"></div>
    <div class="timeline-card">
      <div class="timeline-card-heading">
        <div>
          <span class="status-badge <?= ($event['status'] ?? '') === 'Completed' ? 'status-past' : 'status-upcoming' ?>"><?= h($event['status']) ?></span>
          <span class="event-type-tag"><?= ($event['event_type'] ?? '') === 'super_fight' ? 'Super Fight' : 'Tournament' ?></span>
          <h3><?= h($event['title']) ?></h3>
        </div>
      </div>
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
  </div>
  <?php endif; ?>
</section>
