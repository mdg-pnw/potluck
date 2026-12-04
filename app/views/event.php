<?php
$allergens = (array) cfg('allergens', []);
$diets = (array) cfg('diets', []);
?>
<section class="event-head">
  <h1><?= h($event['name']) ?></h1>
  <?php $meta = array_filter([nice_date($event['date'] ?? ''), $event['location'] ?? '']); ?>
  <?php if ($meta): ?><p class="meta"><?= h(implode(' · ', $meta)) ?></p><?php endif ?>
  <?php if (!empty($event['description'])): ?>
    <div class="desc"><?= nl2br(h($event['description'])) ?></div>
  <?php endif ?>
  <?php if (!empty($event['open'])): ?>
    <p class="hint">Brought something to share? Take a QR label from the food table, put it next to what you brought, and scan it with your phone camera to add it here.</p>
  <?php endif ?>
</section>

<?php if (!$items): ?>
  <p class="empty">No contributions yet. Check back once people start arriving!</p>
<?php else: ?>
  <details class="filters">
    <summary>Filter by allergens and diet</summary>
    <div class="chips">
      <span class="chips-label">Hide contributions that contain:</span>
      <?php foreach ($allergens as $k => $label): ?>
        <label class="chip"><input type="checkbox" data-filter="avoid" value="<?= h($k) ?>"> <?= h($label) ?></label>
      <?php endforeach ?>
    </div>
    <div class="chips">
      <span class="chips-label">Only show contributions that are:</span>
      <?php foreach ($diets as $k => $label): ?>
        <label class="chip"><input type="checkbox" data-filter="need" value="<?= h($k) ?>"> <?= h($label) ?></label>
      <?php endforeach ?>
    </div>
    <p class="small">Allergen details come from each contributor. If you have a serious allergy, check the ingredients photo and ask the contributor.</p>
  </details>

  <p class="count"><span id="shown-count"><?= count($items) ?></span> of <?= count($items) ?> contributions</p>
  <div class="grid" id="items">
    <?php foreach ($items as $it): ?>
      <a class="card" href="<?= url("{$event['id']}/{$it['id']}") ?>"
         data-contains="<?= h(implode(' ', $it['contains'] ?? [])) ?>"
         data-suitable="<?= h(implode(' ', $it['suitable'] ?? [])) ?>">
        <div class="thumb">
          <?php if ($src = media_url($it, 'primary')): ?>
            <img src="<?= h($src) ?>" alt="" loading="lazy">
          <?php endif ?>
        </div>
        <div class="card-body">
          <h3><?= h($it['name']) ?></h3>
          <p class="by">by <?= h($it['brought_by']) ?></p>
          <?php if ($it['rating']['count']): ?>
            <p class="rating-line"><?= stars($it['rating']['avg']) ?> <span class="small">(<?= $it['rating']['count'] ?>)</span></p>
          <?php endif ?>
          <?php if (!empty($it['suitable'])): ?>
            <p class="badges"><?php foreach ($it['suitable'] as $k): ?><span class="badge ok"><?= h($diets[$k] ?? $k) ?></span><?php endforeach ?></p>
          <?php endif ?>
          <?php if (!empty($it['contains'])): ?>
            <p class="contains">Contains: <?= h(label_list($it['contains'], $allergens)) ?></p>
          <?php endif ?>
        </div>
      </a>
    <?php endforeach ?>
  </div>
  <p id="no-match" class="empty" hidden>No contributions match those filters.</p>
<?php endif ?>
