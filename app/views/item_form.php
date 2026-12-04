<?php
/** Shared by "add your contribution" (mode=create) and the edit page (mode=edit). */
$allergens = (array) cfg('allergens', []);
$diets = (array) cfg('diets', []);
$isEdit = $mode === 'edit';
$admin = is_admin();
$err = fn($k) => isset($errors[$k]) ? '<p class="error">' . h($errors[$k]) . '</p>' : '';
$checked = fn($list, $k) => in_array($k, (array) ($item[$list] ?? []), true) ? 'checked' : '';
?>
<?php if ($isEdit): ?>
  <p class="back"><a href="<?= url("{$event['id']}/{$itemId}") ?>">← View public page</a></p>
<?php endif ?>

<section class="panel">
  <h1><?= $isEdit ? 'Edit your contribution' : 'Tell us about your contribution' ?></h1>
  <?php if (!$isEdit): ?>
    <p>You're adding label <code><?= h($itemId) ?></code> to <strong><?= h($event['name']) ?></strong>. Once you post, anyone who scans this label will see your contribution.</p>
  <?php elseif ($admin): ?>
    <p class="small">You're editing as the admin. Owner: <?= h($item['brought_by']) ?> &lt;<?= h($item['email']) ?>&gt;</p>
  <?php else: ?>
    <p class="small">This page is private to you. Keep the link from your email to come back here.</p>
  <?php endif ?>
  <?php if ($errors): ?>
    <div class="flash flash-warning">Please fix the highlighted fields<?= $isEdit ? '' : ' and re-select your photos' ?>.</div>
  <?php endif ?>

  <form method="post" enctype="multipart/form-data" class="stack" data-max-px="<?= (int) cfg('max_image_px', 1600) ?>">
    <?php if ($admin): ?><?= csrf_field() ?><?php endif ?>
    <?php if ($isEdit && !$admin): ?><input type="hidden" name="t" value="<?= h($token ?? '') ?>"><?php endif ?>
    <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

    <label class="field">What did you bring?
      <input type="text" name="name" maxlength="120" required value="<?= h($item['name'] ?? '') ?>" placeholder="e.g. Grandma's potato salad">
      <?= $err('name') ?>
    </label>

    <label class="field">Your name
      <input type="text" name="brought_by" maxlength="120" required value="<?= h($item['brought_by'] ?? '') ?>" autocomplete="name">
      <?= $err('brought_by') ?>
    </label>

    <div class="field">
      <span>Photo of your contribution<?= $isEdit ? '' : ' (required)' ?></span>
      <?php if ($isEdit && ($src = photo_url($item))): ?>
        <img class="preview" src="<?= h($src) ?>" alt="">
        <span class="small">Choose a new photo only if you want to replace this one.</span>
      <?php endif ?>
      <input type="file" name="photo" accept="image/*" data-resize <?= $isEdit ? '' : 'required' ?>>
      <div class="previews"></div>
      <?= $err('photo') ?>
    </div>

    <?php
    $maxLabels = (int) cfg('max_label_photos', 6);
    $labels = $isEdit ? label_photos($item) : [];
    ?>
    <div class="field">
      <span>Photos of ingredient labels (optional, up to <?= $maxLabels ?>)</span>
      <span class="small">Store-bought, or made with a few packaged ingredients? Snap the ingredients and allergen panel of each one so people can check for themselves.</span>
      <?php if ($labels): ?>
        <div class="thumbs">
          <?php foreach ($labels as $file): ?>
            <label class="thumb-remove">
              <img src="<?= h(media_url($item, $file)) ?>" alt="">
              <span><input type="checkbox" name="remove_labels[]" value="<?= h($file) ?>"> Remove</span>
            </label>
          <?php endforeach ?>
        </div>
      <?php endif ?>
      <div class="multi-upload" data-max="<?= $maxLabels ?>" data-existing="<?= count($labels) ?>">
        <div class="upload-slot">
          <input type="file" name="label_photos[]" accept="image/*" multiple data-resize>
          <div class="previews"></div>
        </div>
      </div>
      <p class="small multi-upload-status" role="status"></p>
      <?= $err('label_photos') ?>
    </div>

    <label class="field">Ingredients (optional)
      <textarea name="ingredients" rows="3" maxlength="3000" placeholder="Handy for anything homemade: list what went in."><?= h($item['ingredients'] ?? '') ?></textarea>
    </label>

    <label class="field">Anything else people should know? (optional)
      <textarea name="description" rows="2" maxlength="1000" placeholder="e.g. Pretty spicy! Best served warm."><?= h($item['description'] ?? '') ?></textarea>
    </label>

    <fieldset class="field">
      <legend>This contribution contains</legend>
      <div class="checks">
        <?php foreach ($allergens as $k => $label): ?>
          <label class="inline"><input type="checkbox" name="contains[]" value="<?= h($k) ?>" <?= $checked('contains', $k) ?>> <?= h($label) ?></label>
        <?php endforeach ?>
      </div>
    </fieldset>

    <fieldset class="field">
      <legend>This contribution is</legend>
      <div class="checks">
        <?php foreach ($diets as $k => $label): ?>
          <label class="inline"><input type="checkbox" name="suitable[]" value="<?= h($k) ?>" <?= $checked('suitable', $k) ?>> <?= h($label) ?></label>
        <?php endforeach ?>
      </div>
    </fieldset>

    <label class="field">Your email
      <input type="email" name="email" maxlength="200" required value="<?= h($item['email'] ?? '') ?>" autocomplete="email">
      <span class="privacy">🔒 Your email is never shown or shared with anyone. We only use it to send you a private link to edit this listing and read feedback.</span>
      <?= $err('email') ?>
    </label>

    <button type="submit"><?= $isEdit ? 'Save changes' : 'Post my contribution' ?></button>
  </form>
</section>

<?php if ($isEdit): ?>
  <section class="panel">
    <h2>Feedback (<?= count($feedback) ?>)</h2>
    <?php if (!$feedback): ?>
      <p class="small">No feedback yet. You'll get an email when someone leaves some.</p>
    <?php endif ?>
    <?php foreach ($feedback as $fb): ?>
      <div class="feedback">
        <p><?= stars((float) $fb['rating']) ?> <strong><?= h($fb['name']) ?></strong>
          <?php if ($admin): ?><span class="small">&lt;<?= h($fb['email']) ?>&gt;</span><?php endif ?>
          <span class="small">· <?= h(date('M j, g:i a', (int) $fb['created'])) ?></span></p>
        <?php if ($fb['message'] !== ''): ?><p><?= nl2br(h($fb['message'])) ?></p><?php endif ?>
        <?php if ($admin): ?>
          <form method="post" action="<?= url('admin/event/' . $event['id']) ?>" data-confirm="Delete this feedback?">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_feedback">
            <input type="hidden" name="item" value="<?= h($itemId) ?>">
            <input type="hidden" name="feedback" value="<?= h($fb['id']) ?>">
            <button type="submit" class="link danger">Delete feedback</button>
          </form>
        <?php endif ?>
      </div>
    <?php endforeach ?>
  </section>

  <?php if ($admin): ?>
    <section class="panel danger-zone">
      <form method="post" action="<?= url('admin/event/' . $event['id']) ?>" data-confirm="Remove this contribution from the event?">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete_item">
        <input type="hidden" name="item" value="<?= h($itemId) ?>">
        <button type="submit" class="danger">Remove this contribution</button>
      </form>
    </section>
  <?php endif ?>
<?php endif ?>
