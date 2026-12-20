<section class="page-hero"><h1>Official Rankings</h1><p>Top rankings for Right Arm and Left Arm across all weight classes.</p></section>
<section class="section">
  <div class="ranking-filters" aria-label="Ranking filters">
    <label for="ranking-search">Search athlete</label>
    <input id="ranking-search" type="search" placeholder="Name or weight class">
    <div class="hand-filter" role="group" aria-label="Filter by arm">
      <button type="button" class="filter-button active" data-hand="all">Both Hands</button>
      <button type="button" class="filter-button" data-hand="right">Right Arm</button>
      <button type="button" class="filter-button" data-hand="left">Left Arm</button>
    </div>
  </div>
  <?php foreach ($rankings as $category): ?>
  <div class="ranking-block" data-category="<?= h($category['name']) ?>">
    <h2 class="ranking-category"><?= h($category['name']) ?></h2>
    <div class="rankings-grid">
      <?php foreach ([['right', 'Right Arm', 'rows'], ['left', 'Left Arm', 'left_rows']] as [$hand, $title, $key]): ?>
      <div class="arm-ranking" data-hand="<?= h($hand) ?>">
        <h3><?= h($title) ?></h3>
        <table class="ranking-table">
          <thead><tr><th class="rank-col">Rank</th><th class="name-col">Name</th></tr></thead>
          <tbody>
          <?php foreach ($category[$key] ?? [] as $row): ?>
            <tr class="<?= (int)$row['rank'] === 1 ? 'rank-first' : '' ?>">
              <td class="rank-col"><?= h($row['rank']) ?></td>
              <td class="name-col">
                <?php if (($row['move'] ?? 'none') === 'up'): ?><span class="rank-arrow up-arrow">▲</span><?php endif; ?>
                <?php if (($row['move'] ?? 'none') === 'down'): ?><span class="rank-arrow down-arrow">▼</span><?php endif; ?>
                <?php $teamMemberSlug = teamMemberSlugForName((string)($row['name'] ?? '')); ?>
                <?php if ($teamMemberSlug !== null): ?>
                  <a class="wrestler-name" href="/athlete/<?= rawurlencode($teamMemberSlug) ?>"><?= h($row['name']) ?></a>
                <?php else: ?>
                  <span class="wrestler-name"><?= h($row['name']) ?></span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; ?>
</section>
<script>
  (function () {
    const search = document.getElementById('ranking-search');
    const buttons = Array.from(document.querySelectorAll('.filter-button'));
    let selectedHand = 'all';
    function applyFilters() {
      const query = (search.value || '').trim().toLowerCase();
      document.querySelectorAll('.ranking-block').forEach(block => {
        let visibleRows = false;
        block.querySelectorAll('.arm-ranking').forEach(arm => {
          const handMatches = selectedHand === 'all' || arm.dataset.hand === selectedHand;
          arm.classList.toggle('is-hidden', !handMatches);
          arm.querySelectorAll('tbody tr').forEach(row => {
            const categoryMatches = !query || block.dataset.category.toLowerCase().includes(query);
            const nameMatches = !query || row.textContent.toLowerCase().includes(query);
            const visible = categoryMatches && nameMatches && handMatches;
            row.classList.toggle('is-hidden', !visible);
            if (visible) visibleRows = true;
          });
        });
        block.classList.toggle('is-hidden', !visibleRows && Boolean(query));
      });
    }
    buttons.forEach(button => button.addEventListener('click', () => {
      selectedHand = button.dataset.hand;
      buttons.forEach(item => item.classList.toggle('active', item === button));
      applyFilters();
    }));
    search.addEventListener('input', applyFilters);
  })();
</script>
