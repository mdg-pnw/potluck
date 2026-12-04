<?php $err = fn($k) => isset($errors[$k]) ? '<p class="error">' . h($errors[$k]) . '</p>' : ''; ?>
<?php
// Server check: only shown when something needs attention.
$checks = [];
if (PHP_VERSION_ID < 80100) $checks[] = 'PHP ' . PHP_VERSION . ' is too old. Potluck needs PHP 8.1 or newer.';
if (!class_exists('finfo')) $checks[] = 'The fileinfo extension is missing, so photo uploads will fail.';
if (!extension_loaded('gd')) $checks[] = 'The gd extension is missing. Uploads still work, but the server can\'t shrink or rotate photos the browser didn\'t.';
if (!extension_loaded('openssl')) $checks[] = 'The openssl extension is missing, so encrypted SMTP connections will fail.';
if (!cfg('base_url')) $checks[] = 'base_url isn\'t set in app/config.php. Set it before printing labels so QR codes use the right address.';
if (!cfg('mail.from_email') && !cfg('mail.smtp_user')) $checks[] = 'Email isn\'t configured, so contributors won\'t receive their edit links.';
?>
<?php if ($checks): ?>
  <div class="flash flash-warning">
    <strong>Server check</strong>
    <ul><?php foreach ($checks as $c): ?><li><?= h($c) ?></li><?php endforeach ?></ul>
  </div>
<?php endif ?>
<h1>Events</h1>

<?php if ($events): ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Event</th><th>Date</th><th>Contributions</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($events as $e): ?>
          <tr>
            <td><a href="<?= url('admin/event/' . $e['id']) ?>"><?= h($e['name']) ?></a></td>
            <td><?= h($e['date'] ?? '') ?></td>
            <td><?= (int) $e['item_count'] ?></td>
            <td><?= !empty($e['open']) ? 'Open' : 'Closed' ?></td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
<?php else: ?>
  <p class="empty">No events yet.</p>
<?php endif ?>

<section class="panel">
  <h2>Create an event</h2>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create_event">
    <label class="field">Name
      <input type="text" name="name" maxlength="150" required value="<?= h($old['name'] ?? '') ?>" placeholder="e.g. Winter Solstice Potluck">
      <?= $err('name') ?>
    </label>
    <div class="row">
      <label class="field">Date (optional)
        <input type="date" name="date" value="<?= h($old['date'] ?? '') ?>">
        <?= $err('date') ?>
      </label>
      <label class="field">Location (optional)
        <input type="text" name="location" maxlength="200" value="<?= h($old['location'] ?? '') ?>">
      </label>
    </div>
    <label class="field">Description (optional)
      <textarea name="description" rows="4" maxlength="4000"><?= h($old['description'] ?? '') ?></textarea>
    </label>
    <button type="submit">Create event</button>
  </form>
</section>
