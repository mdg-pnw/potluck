<section class="panel narrow">
  <h1>Welcome! Set an admin password</h1>
  <p>This is the only account the app has. You'll use it to create events and edit or remove contributions.</p>
  <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif ?>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <label class="field">Password (8+ characters)
      <input type="password" name="password" minlength="8" required autocomplete="new-password">
    </label>
    <label class="field">Same password again
      <input type="password" name="password2" minlength="8" required autocomplete="new-password">
    </label>
    <button type="submit">Save password</button>
  </form>
  <p class="small">Forgot it later? Delete <code>data/admin.json</code> on the server and open this page again.</p>
</section>
