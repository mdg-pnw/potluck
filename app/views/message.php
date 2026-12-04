<section class="panel narrow">
  <h1><?= h($title) ?></h1>
  <p><?= h($message) ?></p>
  <?php if (isset($event['id'])): ?>
    <p><a class="button" href="<?= url($event['id']) ?>">See all dishes</a></p>
  <?php endif ?>
</section>
