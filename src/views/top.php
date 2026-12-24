<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title><?= e($title) ?> · CharKeeper</title>
<link rel="icon" href="assets/icon.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/style.css">
<?php foreach ($scripts as $script): ?>
<script src="assets/<?= e($script) ?>" defer></script>
<?php endforeach ?>
</head>
<body>
<header class="site">
  <a class="brand" href="index.php">CharKeeper</a>
<?php if ($user): ?>
  <nav><a href="index.php">Characters</a> <a href="encounters.php">Encounters<?php if ($waiting = count_waiting((int) $user['id'])): ?> <span class="badge"><?= $waiting ?><span class="sr"> waiting for you</span></span><?php endif ?></a> <a href="campaigns.php">Campaigns<?php if ($invitations = count_invitations((int) $user['id'])): ?> <span class="badge"><?= $invitations ?><span class="sr"> invitations</span></span><?php endif ?></a></nav>
  <form method="post" action="logout.php">
    <?= csrf_field() ?>
    <span class="muted"><?= e($user['username']) ?></span>
    <button class="quiet">Sign out</button>
  </form>
<?php endif ?>
</header>
<main>
<?php if ($flash): ?>
<p class="flash" role="status"><?= e($flash) ?></p>
<?php endif ?>
