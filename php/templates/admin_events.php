<section class="page-hero admin-page-hero"><h1>Manage Events</h1><p>Add, edit, or remove tournaments and super fights.</p>
<div class="admin-nav-buttons"><a href="/admin/team_registration" class="btn btn-ghost">Team Registrations</a><a href="/admin/event_registration" class="btn btn-ghost">Event Registrations</a><a href="/admin/rankings" class="btn btn-ghost">Manage Rankings</a></div>
<form action="/admin/logout" method="POST" class="admin-logout-form"><?= csrfField() ?><button type="submit" class="admin-logout-btn">Log out</button></form></section>
<section class="section admin-section admin-events-section">
<?php foreach (flashes() as [$category, $message]): ?><div class="flash <?= h($category) ?>"><?= h($message) ?></div><?php endforeach; ?>
<div class="form-card">
  <h3>Tournament Registration Deadline</h3>
  <p><?= $registration_deadline ? 'Online registration closes on <strong>' . h($registration_deadline) . '</strong>.' : 'No deadline set.' ?></p>
  <form action="/admin/events/registration_deadline" method="POST" class="admin-deadline-form"><?= csrfField() ?><input type="date" name="registration_deadline" value="<?= h($registration_deadline) ?>"><button class="submit-btn">Save Deadline</button></form>
</div>
<details class="form-card admin-collapsible"><summary class="admin-collapsible-summary">+ Add New Event</summary>
<form action="/admin/events/add" method="POST" enctype="multipart/form-data" class="admin-event-form">
  <?= eventFormFields(null) ?>
  <button type="submit" class="submit-btn">Add Event</button>
</form></details>
<?php foreach ($events as $index => $event): ?>
<div class="form-card admin-event-row">
  <div class="admin-event-summary">
    <?php if (!empty($event['poster_filename'])): ?><img src="/static/uploads/<?= h($event['poster_filename']) ?>" alt="" class="admin-poster-thumb"><?php endif; ?>
    <div><h3><?= h($event['title']) ?></h3><p><?= h($event['day']) ?> <?= h($event['month']) ?> <?= h($event['year']) ?> · <?= h($event['status']) ?></p></div>
    <form action="/admin/events/delete" method="POST" onsubmit="return confirm('Delete this event?');"><?= csrfField() ?><input type="hidden" name="event_index" value="<?= $index ?>"><button class="admin-btn admin-btn-delete">Delete</button></form>
  </div>
  <details class="admin-collapsible"><summary class="admin-collapsible-summary">Edit</summary>
    <form action="/admin/events/edit" method="POST" enctype="multipart/form-data" class="admin-event-form">
      <input type="hidden" name="event_index" value="<?= $index ?>">
      <?= eventFormFields($event) ?>
      <button type="submit" class="submit-btn">Save Event</button>
    </form>
  </details>
</div>
<?php endforeach; ?>
</section>
