<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="robots" content="noindex, nofollow">
<title>QR labels · <?= h($event['name']) ?></title>
<link rel="stylesheet" href="<?= asset('style.css') ?>">
</head>
<body class="labels-page">
<div class="no-print labels-controls">
  <p><a href="<?= url('admin/event/' . $event['id']) ?>">← Back to event</a></p>
  <h1>QR labels for <?= h($event['name']) ?></h1>
  <p>Print this page, cut the labels apart, and leave them by the food table. Guests scan one with their phone camera, put it next to their dish, and fill in the form. Reloading makes a new set of IDs.</p>
  <form method="get" class="inline-form">
    <label>How many <input type="number" name="count" value="<?= (int) $count ?>" min="1" max="120"></label>
    <button type="submit">New sheet</button>
    <button type="button" onclick="window.print()">Print</button>
  </form>
</div>

<div class="sheet">
  <?php foreach ($ids as $id): ?>
    <div class="label">
      <div class="label-qr" data-qr="<?= h(abs_url("{$event['id']}/$id")) ?>"></div>
      <div class="label-text">
        <strong>Scan to add your dish</strong>
        <span><?= h($event['name']) ?></span>
        <code><?= h($id) ?></code>
      </div>
    </div>
  <?php endforeach ?>
</div>

<script src="<?= asset('qrcode.js') ?>"></script>
<script src="<?= asset('app.js') ?>"></script>
</body>
</html>
