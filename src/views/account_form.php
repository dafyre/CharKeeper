<div class="narrow panel">
  <h1><?= e($heading) ?></h1>
<?php if ($error): ?>
  <p class="error" role="alert"><?= e($error) ?></p>
<?php endif ?>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <label>Username
      <input name="username" value="<?= e($username) ?>" autocomplete="username" autocapitalize="none" maxlength="32" required autofocus>
    </label>
    <label>Password
      <input type="password" name="password" autocomplete="<?= $isNew ? 'new-password' : 'current-password' ?>" <?= $isNew ? 'minlength="' . MIN_PASSWORD . '"' : '' ?> required>
    </label>
    <button class="primary"><?= e($heading) ?></button>
  </form>
<?php if ($isNew): ?>
  <p>Already have an account? <a href="login.php">Sign in</a></p>
<?php elseif (config('allow_registration')): ?>
  <p>New here? <a href="register.php">Create account</a></p>
<?php endif ?>
</div>
