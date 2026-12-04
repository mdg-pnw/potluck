<?php $err = fn($k) => isset($errors[$k]) ? '<p class="error">' . h($errors[$k]) . '</p>' : ''; ?>
<h1>Events</h1>

<?php if ($events): ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Event</th><th>Date</th><th>Dishes</th><th>Status</th></tr></thead>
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
