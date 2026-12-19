<section class="page-hero admin-page-hero"><h1>Manage Rankings</h1><p>Add, edit, or remove wrestlers from public rankings.</p>
<div class="admin-nav-buttons"><a href="/admin/team_registration" class="btn btn-ghost">Team Registrations</a><a href="/admin/event_registration" class="btn btn-ghost">Event Registrations</a><a href="/admin/events" class="btn btn-ghost">Manage Events</a></div>
<form action="/admin/logout" method="POST" class="admin-logout-form"><?= csrfField() ?><button type="submit" class="admin-logout-btn">Log out</button></form></section>
<section class="section admin-section admin-rankings-section">
<?php foreach (flashes() as [$category, $message]): ?><div class="flash <?= h($category) ?>"><?= h($message) ?></div><?php endforeach; ?>
<div class="form-card"><h3>Add New Category</h3><form action="/admin/rankings/category/add" method="POST" class="admin-inline-form"><?= csrfField() ?><input name="category_name" placeholder="e.g. -90kg Class" required><button class="submit-btn">Add Category</button></form></div>
<?php foreach ($rankings as $catIndex => $category): ?>
<div class="ranking-block admin-ranking-block">
  <div class="admin-ranking-header"><h2 class="ranking-category"><?= h($category['name']) ?></h2>
    <form action="/admin/rankings/category/delete" method="POST" onsubmit="return confirm('Delete this category?');"><?= csrfField() ?><input type="hidden" name="cat_index" value="<?= $catIndex ?>"><button class="admin-btn admin-btn-delete">Delete Category</button></form>
  </div>
  <div class="rankings-grid">
  <?php foreach ([['right', 'Right Arm', 'rows'], ['left', 'Left Arm', 'left_rows']] as [$side, $title, $key]): ?>
    <div class="arm-ranking"><h3><?= h($title) ?></h3>
      <?php foreach ($category[$key] ?? [] as $rowIndex => $row): ?>
      <form id="ranking-edit-<?= $catIndex ?>-<?= h($side) ?>-<?= $rowIndex ?>" action="/admin/rankings/row/edit" method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="cat_index" value="<?= $catIndex ?>"><input type="hidden" name="row_index" value="<?= $rowIndex ?>"><input type="hidden" name="side" value="<?= h($side) ?>">
      </form>
      <?php endforeach; ?>
      <table class="ranking-table"><thead><tr><th>Rank</th><th>Name</th><th>Move</th><th>Actions</th></tr></thead><tbody>
      <?php foreach ($category[$key] ?? [] as $rowIndex => $row): ?>
      <tr>
        <td><input type="number" name="rank" form="ranking-edit-<?= $catIndex ?>-<?= h($side) ?>-<?= $rowIndex ?>" value="<?= h($row['rank']) ?>" min="1" required></td>
        <td><input type="text" name="name" form="ranking-edit-<?= $catIndex ?>-<?= h($side) ?>-<?= $rowIndex ?>" value="<?= h($row['name']) ?>" required></td>
        <td><select name="move" form="ranking-edit-<?= $catIndex ?>-<?= h($side) ?>-<?= $rowIndex ?>"><option value="none" <?= ($row['move'] ?? 'none') === 'none' ? 'selected' : '' ?>>None</option><option value="up" <?= ($row['move'] ?? '') === 'up' ? 'selected' : '' ?>>Up</option><option value="down" <?= ($row['move'] ?? '') === 'down' ? 'selected' : '' ?>>Down</option></select></td>
        <td>
          <button type="submit" form="ranking-edit-<?= $catIndex ?>-<?= h($side) ?>-<?= $rowIndex ?>" class="admin-btn admin-btn-save">Save</button>
          <form action="/admin/rankings/row/delete" method="POST" style="display:inline" onsubmit="return confirm('Remove <?= h($row['name']) ?>?');"><?= csrfField() ?><input type="hidden" name="cat_index" value="<?= $catIndex ?>"><input type="hidden" name="row_index" value="<?= $rowIndex ?>"><input type="hidden" name="side" value="<?= h($side) ?>"><button class="admin-btn admin-btn-delete">Delete</button></form>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody></table>
      <form action="/admin/rankings/row/add" method="POST" class="admin-inline-form">
        <?= csrfField() ?>
        <input type="hidden" name="cat_index" value="<?= $catIndex ?>"><input type="hidden" name="side" value="<?= h($side) ?>">
        <input type="number" name="rank" placeholder="Rank" min="1" required><input type="text" name="name" placeholder="Wrestler name" required>
        <select name="move"><option value="none">None</option><option value="up">Up</option><option value="down">Down</option></select><button class="submit-btn">Add</button>
      </form>
    </div>
  <?php endforeach; ?>
  </div>
</div>
<?php endforeach; ?>
</section>
