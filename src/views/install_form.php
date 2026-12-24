<?php if ($done): ?>
<div class="narrow panel">
<?php if ($configToSave === null): ?>
  <h1>CharKeeper is ready</h1>
  <p>The database is set up and the admin account <b><?= e($s['username']) ?></b> is waiting for you.</p>
  <a class="button primary" href="login.php">Sign in</a>
<?php else: ?>
  <h1>One step left</h1>
  <p>The database and admin account are ready, but the web server isn’t allowed to write <code>config.php</code>. Save this as <code>config.php</code> in the main CharKeeper folder, next to <code>config.example.php</code>. Copy it before you leave this page.</p>
  <label>config.php<textarea rows="12" readonly spellcheck="false">
<?= e($configToSave) ?></textarea></label>
  <p></p>
  <a class="button primary" href="login.php">I’ve saved it, sign in</a>
<?php endif ?>
</div>
<?php else: ?>
<div class="narrow">
  <h1>Set up CharKeeper</h1>
<?php if ($errors): ?>
  <div class="error" role="alert">
    <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach ?></ul>
  </div>
<?php endif ?>
  <form method="post" class="edit">
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <fieldset class="panel">
      <legend>MySQL database</legend>
      <div class="stack">
        <label>Host<input name="db_host" value="<?= e($s['db_host']) ?>" autocapitalize="none" required></label>
        <label>Port<input type="number" name="db_port" value="<?= e($s['db_port']) ?>" min="1" max="65535" required></label>
        <label>Database name<input name="db_name" value="<?= e($s['db_name']) ?>" maxlength="64" autocapitalize="none" required></label>
        <label>Database user<input name="db_user" value="<?= e($s['db_user']) ?>" autocomplete="off" autocapitalize="none" required></label>
        <label>Database password<input type="password" name="db_pass" autocomplete="off"></label>
      </div>
      <p class="muted">If the database doesn’t exist yet, CharKeeper creates it when this user is allowed to.</p>
    </fieldset>
    <fieldset class="panel">
      <legend>Admin account</legend>
      <div class="stack">
        <label>Username<input name="username" value="<?= e($s['username']) ?>" maxlength="32" autocomplete="username" autocapitalize="none" required></label>
        <label>Password, at least <?= MIN_PASSWORD ?> characters<input type="password" name="password" autocomplete="new-password" minlength="<?= MIN_PASSWORD ?>" required></label>
        <label>Password again<input type="password" name="password_again" autocomplete="new-password" required></label>
        <label class="check"><input type="checkbox" name="allow_registration" value="1" <?= $s['allow_registration'] ? 'checked' : '' ?>>Let other people create accounts</label>
      </div>
    </fieldset>
    <button class="primary">Set up CharKeeper</button>
  </form>
</div>
<?php endif ?>
