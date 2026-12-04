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
  <p>Print this page, cut the labels apart, and leave them by the food table. Guests scan one with their phone camera, put it next to what they brought, and fill in the form. Reloading makes a new set of IDs.</p>
  <form method="get" class="inline-form">
    <label>How many <input type="number" name="count" value="<?= (int) $count ?>" min="1" max="120"></label>
    <button type="submit">New sheet</button>
    <button type="button" onclick="window.print()">Print</button>
  </form>

  <h2>Download just the QR codes</h2>
  <p class="small">Get the codes on this sheet as separate image files in a .zip, with no text, for use in your own label or sticker software. Each file is named after its label ID, and <code>urls.csv</code> lists every ID with the address it points to.</p>
  <div class="inline-form" id="qr-download"
       data-filename="<?= h(trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($event['name'])), '-') ?: 'potluck') ?>-qr-codes.zip"
       data-autostart="<?= !empty($_GET['download']) ? '1' : '' ?>">
    <label>Format
      <select id="qr-format">
        <option value="png-600" selected>PNG, 600 px</option>
        <option value="png-300">PNG, 300 px</option>
        <option value="png-1200">PNG, 1200 px</option>
        <option value="svg">SVG (scales to any size)</option>
      </select>
    </label>
    <button type="button" id="qr-download-btn">Download .zip</button>
    <span class="small" id="qr-download-status" role="status"></span>
  </div>
</div>

<div class="sheet">
  <?php foreach ($ids as $id): ?>
    <div class="label">
      <div class="label-qr" data-qr="<?= h(abs_url("{$event['id']}/$id")) ?>" data-id="<?= h($id) ?>"></div>
      <div class="label-text">
        <strong>Scan to add your contribution</strong>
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
