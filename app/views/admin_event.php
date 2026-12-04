<?php
$err = fn($k) => isset($errors[$k]) ? '<p class="error">' . h($errors[$k]) . '</p>' : '';
$publicUrl = abs_url($event['id']);
?>
<p class="back"><a href="<?= url('admin') ?>">← All events</a></p>
<h1><?= h($event['name']) ?></h1>

<section class="panel share">
  <div>
    <h2>Event link</h2>
    <p class="small">Share this so people can browse the contributions. The QR code works well on a sign at the entrance.</p>
    <div class="copy-row"><input type="text" readonly value="<?= h($publicUrl) ?>"><button type="button" data-copy>Copy</button></div>
    <p><a href="<?= url($event['id']) ?>" target="_blank">Open the public page ↗</a></p>

    <h2>QR labels for contributions</h2>
    <p class="small">Each label links to a fresh, unused contribution page. Print a sheet, cut them apart, and leave them by the food table. Every sheet has new IDs, so print as many as you like. If you'd rather use your own label software, download just the QR codes as images instead.</p>
    <form method="get" action="<?= url('admin/event/' . $event['id'] . '/labels') ?>" class="inline-form" target="_blank">
      <label>How many <input type="number" name="count" value="24" min="1" max="120"></label>
      <button type="submit">Make label sheet</button>
      <button type="submit" name="download" value="1" class="secondary">Download QR codes (.zip)</button>
    </form>
  </div>
  <div class="qr-box" data-qr="<?= h($publicUrl) ?>" aria-label="QR code for the event link"></div>
</section>

<section class="panel">
  <h2>Contributions (<?= count($items) ?>)</h2>
  <?php if (!$items): ?>
    <p class="empty">No contributions yet.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="items-table">
        <thead><tr><th></th><th>Contribution</th><th>Brought by</th><th>Rating</th><th>Label</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($items as $it): ?>
            <tr>
              <td><?php if ($src = media_url($it, 'primary')): ?><img class="mini" src="<?= h($src) ?>" alt="" loading="lazy"><?php endif ?></td>
              <td><a href="<?= url("{$event['id']}/{$it['id']}") ?>"><?= h($it['name']) ?></a></td>
              <td><?= h($it['brought_by']) ?><br><span class="small"><?= h($it['email']) ?></span></td>
              <td><?= $it['rating']['count'] ? stars($it['rating']['avg']) . ' <span class="small">(' . $it['rating']['count'] . ')</span>' : '<span class="small">none</span>' ?>
                <?php if ($it['feedback_count']): ?><br><span class="small"><?= $it['feedback_count'] ?> feedback</span><?php endif ?></td>
              <td><code><?= h($it['id']) ?></code></td>
              <td><div class="actions">
                <a class="button small-btn" href="<?= url("{$event['id']}/{$it['id']}/edit") ?>">Edit</a>
                <form method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="resend_link">
                  <input type="hidden" name="item" value="<?= h($it['id']) ?>">
                  <button type="submit" class="small-btn secondary">Resend link</button>
                </form>
                <form method="post" data-confirm="Remove &quot;<?= h($it['name']) ?>&quot;?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_item">
                  <input type="hidden" name="item" value="<?= h($it['id']) ?>">
                  <button type="submit" class="small-btn danger">Remove</button>
                </form>
              </div></td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>
  <?php endif ?>
</section>

<section class="panel">
  <h2>Event details</h2>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="update_event">
    <label class="field">Name
      <input type="text" name="name" maxlength="150" required value="<?= h($event['name']) ?>">
      <?= $err('name') ?>
    </label>
    <div class="row">
      <label class="field">Date
        <input type="date" name="date" value="<?= h($event['date'] ?? '') ?>">
        <?= $err('date') ?>
      </label>
      <label class="field">Location
        <input type="text" name="location" maxlength="200" value="<?= h($event['location'] ?? '') ?>">
      </label>
    </div>
    <label class="field">Description
      <textarea name="description" rows="4" maxlength="4000"><?= h($event['description'] ?? '') ?></textarea>
    </label>
    <label class="inline"><input type="checkbox" name="open" value="1" <?= !empty($event['open']) ? 'checked' : '' ?>> Accepting new contributions (untick after the event to stop new labels being used)</label>
    <button type="submit">Save details</button>
  </form>
</section>

<section class="panel danger-zone">
  <h2>Delete event</h2>
  <p class="small">Removes the event and all its contributions, photos and feedback. The files are moved to <code>data/trash/</code>, not destroyed.</p>
  <form method="post" data-confirm="Delete this whole event and every contribution in it?">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="delete_event">
    <button type="submit" class="danger">Delete event</button>
  </form>
</section>
