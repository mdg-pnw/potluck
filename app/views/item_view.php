<?php
$allergens = (array) cfg('allergens', []);
$diets = (array) cfg('diets', []);
$err = fn($k) => isset($errors[$k]) ? '<p class="error">' . h($errors[$k]) . '</p>' : '';
?>
<p class="back"><a href="<?= url($event['id']) ?>">← All contributions</a></p>

<article class="panel item">
  <?php if ($src = photo_url($item)): ?>
    <a href="<?= h($src) ?>"><img class="hero" src="<?= h($src) ?>" alt="Photo of <?= h($item['name']) ?>"></a>
  <?php endif ?>
  <h1><?= h($item['name']) ?></h1>
  <p class="by">Brought by <?= h($item['brought_by']) ?></p>
  <p class="rating-line">
    <?php if ($rating['count']): ?>
      <?= stars($rating['avg']) ?> <?= number_format($rating['avg'], 1) ?> from <?= $rating['count'] ?> rating<?= $rating['count'] === 1 ? '' : 's' ?>
    <?php else: ?>
      <span class="small">No ratings yet</span>
    <?php endif ?>
  </p>

  <?php if (!empty($item['suitable'])): ?>
    <p class="badges"><?php foreach ($item['suitable'] as $k): ?><span class="badge ok"><?= h($diets[$k] ?? $k) ?></span><?php endforeach ?></p>
  <?php endif ?>
  <?php if (!empty($item['contains'])): ?>
    <p class="contains"><strong>Contains:</strong> <?= h(label_list($item['contains'], $allergens)) ?></p>
  <?php else: ?>
    <p class="small">No allergens were checked for this contribution. Ask the contributor if you're unsure.</p>
  <?php endif ?>

  <?php if (!empty($item['description'])): ?>
    <div class="desc"><?= nl2br(h($item['description'])) ?></div>
  <?php endif ?>
  <?php if (!empty($item['ingredients'])): ?>
    <h2>Ingredients</h2>
    <p><?= nl2br(h($item['ingredients'])) ?></p>
  <?php endif ?>
  <?php if ($labels = label_photos($item)): ?>
    <h2>Ingredient label<?= count($labels) > 1 ? 's' : '' ?></h2>
    <div class="label-grid">
      <?php foreach ($labels as $n => $file): $src = media_url($item, $file); ?>
        <a href="<?= h($src) ?>"><img src="<?= h($src) ?>" alt="Ingredients label <?= $n + 1 ?> for <?= h($item['name']) ?>" loading="lazy"></a>
      <?php endforeach ?>
    </div>
    <p class="small">Tap a photo to see it full size.</p>
  <?php endif ?>

  <?php if (is_admin()): ?>
    <p><a class="button secondary" href="<?= url("{$event['id']}/{$item['id']}/edit") ?>">Edit as admin</a></p>
  <?php endif ?>
</article>

<section class="panel">
  <h2>Leave feedback</h2>
  <form method="post" class="stack">
    <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

    <fieldset class="field">
      <legend>Your rating</legend>
      <div class="stars-input">
        <?php for ($n = 5; $n >= 1; $n--): ?>
          <input type="radio" id="r<?= $n ?>" name="fb_rating" value="<?= $n ?>" <?= ($old['fb_rating'] ?? 0) === $n ? 'checked' : '' ?> <?= $n === 5 ? 'required' : '' ?>>
          <label for="r<?= $n ?>" title="<?= $n ?> star<?= $n > 1 ? 's' : '' ?>">★</label>
        <?php endfor ?>
      </div>
      <?= $err('fb_rating') ?>
    </fieldset>

    <label class="field">Your name
      <input type="text" name="fb_name" maxlength="80" required value="<?= h($old['fb_name'] ?? '') ?>" autocomplete="name">
      <?= $err('fb_name') ?>
    </label>
    <label class="field">Your email
      <input type="email" name="fb_email" maxlength="200" required value="<?= h($old['fb_email'] ?? '') ?>" autocomplete="email">
      <span class="small">Only the organizer can see this. It's never shown or shared.</span>
      <?= $err('fb_email') ?>
    </label>
    <label class="field">Message for the contributor (optional)
      <textarea name="fb_message" rows="3" maxlength="2000"><?= h($old['fb_message'] ?? '') ?></textarea>
    </label>
    <p class="small">Your star rating counts toward the public average. Your message goes privately to the contributor.</p>
    <button type="submit">Send feedback</button>
  </form>
</section>
