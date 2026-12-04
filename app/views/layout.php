<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= h(!empty($title) ? "$title · " : '') ?><?= h(cfg('site_title', 'Potluck')) ?></title>
<link rel="stylesheet" href="<?= asset('style.css') ?>">
</head>
<body>
<header class="topbar">
  <div class="wrap topbar-inner">
    <a class="brand" href="<?= isset($event['id']) ? url($event['id']) : url('') ?>">
      <span aria-hidden="true">🍲</span> <?= h(isset($event['name']) ? $event['name'] : cfg('site_title', 'Potluck')) ?>
    </a>
    <?php if (is_admin()): ?>
      <nav class="topnav">
        <?php if (isset($event['id'])): ?><a href="<?= url('admin/event/' . $event['id']) ?>">Manage event</a><?php endif ?>
        <a href="<?= url('admin') ?>">All events</a>
        <a href="<?= url('admin/logout') ?>">Log out</a>
      </nav>
    <?php endif ?>
  </div>
</header>
<main class="wrap">
  <?php foreach (take_flashes() as $f): ?>
    <div class="flash flash-<?= h($f['type']) ?>" role="status">
      <?= h($f['msg']) ?>
      <?php if (!empty($f['link'])): ?>
        <div class="copy-row"><input type="text" readonly value="<?= h($f['link']) ?>"><button type="button" data-copy>Copy</button></div>
      <?php endif ?>
    </div>
  <?php endforeach ?>
  <?= $content ?>
</main>
<?php if ($footer = trim((string) cfg('footer_html', ''))): ?>
  <footer class="site-footer"><div class="wrap"><?= $footer /* trusted: set by the site owner in config.php */ ?></div></footer>
<?php endif ?>
<script src="<?= asset('qrcode.js') ?>"></script>
<script src="<?= asset('app.js') ?>"></script>
</body>
</html>
