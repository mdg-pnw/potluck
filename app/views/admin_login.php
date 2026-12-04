<section class="panel narrow">
  <h1>Admin login</h1>
  <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif ?>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <label class="field">Password
      <input type="password" name="password" required autofocus autocomplete="current-password">
    </label>
    <button type="submit">Log in</button>
  </form>
</section>
