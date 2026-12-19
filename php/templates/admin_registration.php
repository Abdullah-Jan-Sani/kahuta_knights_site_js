<section class="page-hero">
  <h1><?= h($page_heading) ?></h1><p><?= h($note) ?></p>
  <div class="admin-nav-buttons">
    <a href="/admin/team_registration" class="btn <?= $admin_tab === 'team_registration' ? 'btn-primary' : 'btn-ghost' ?>">Team Registrations</a>
    <a href="/admin/event_registration" class="btn <?= $admin_tab === 'event_registration' ? 'btn-primary' : 'btn-ghost' ?>">Event Registrations</a>
    <a href="/admin/rankings" class="btn btn-ghost">Manage Rankings</a>
    <a href="/admin/events" class="btn btn-ghost">Manage Events</a>
  </div>
  <form action="/admin/logout" method="POST" class="admin-logout-form"><?= csrfField() ?><button type="submit" class="admin-logout-btn">Log out</button></form>
</section>
<section class="section">
<?php foreach (flashes() as [$category, $message]): ?><div class="flash <?= h($category) ?>"><?= h($message) ?></div><?php endforeach; ?>
<?php if ($rows): ?>
<div class="table-card"><table class="table"><thead><tr>
<?php foreach ($columns as $column): ?><th><?= h($column) ?></th><?php endforeach; ?>
<?php if ($admin_tab === 'team_registration'): ?><th>Actions</th><?php endif; ?>
</tr></thead><tbody>
<?php foreach ($rows as $index => $row): ?>
<tr>
<?php foreach ($columns as $column): ?>
  <td>
    <?php if ($column === 'Screenshot File' && !empty($row[$column])): ?>
      <a class="btn btn-ghost" href="/admin/upload?file=<?= rawurlencode((string)$row[$column]) ?>" target="_blank" rel="noopener">View</a>
    <?php else: ?><?= h($row[$column] ?? '') ?><?php endif; ?>
  </td>
<?php endforeach; ?>
<?php if ($admin_tab === 'team_registration'): ?>
<td>
  <?php foreach (['approve' => 'Approve', 'waiting_list' => 'Waiting List', 'reject' => 'Reject'] as $action => $label): ?>
  <form action="/admin/team_registration/action" method="POST" style="display:inline">
    <?= csrfField() ?>
    <input type="hidden" name="row_index" value="<?= $index ?>"><input type="hidden" name="action" value="<?= h($action) ?>">
    <button type="submit" class="btn"><?= h($label) ?></button>
  </form>
  <?php endforeach; ?>
</td>
<?php endif; ?>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?><p>No registrations found yet.</p><?php endif; ?>
</section>
