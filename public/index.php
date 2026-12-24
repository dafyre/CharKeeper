<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$user = require_login();
$characters = list_characters((int) $user['id']); // campaign copies are on the Campaigns page

page_top('Your characters', $user);
?>
<div class="title-row">
  <h1>Your characters</h1>
  <?php if ($characters): ?><a class="button primary" href="edit.php">New character</a><?php endif ?>
</div>
<?php if (!$characters): ?>
<div class="panel empty">
  <p>No characters yet. Add one and CharKeeper works out the modifiers, saves and skills for you.</p>
  <a class="button primary" href="edit.php">New character</a>
</div>
<?php else: ?>
<ul class="roster">
<?php foreach ($characters as $c): ?>
  <li>
    <a href="character.php?id=<?= e($c['id']) ?>">
      <span class="roster-head">
        <?= portrait_html($c['portrait'], $c['name']) ?>
        <span>
          <span class="roster-name"><?= e($c['name']) ?></span>
          <span class="muted"><?= e(trim("Level {$c['level']} {$c['species']} {$c['class']}")) ?><?= $c['subclass'] !== '' ? ', ' . e($c['subclass']) : '' ?></span>
        </span>
      </span>
      <span class="roster-stats">
        <span><b><?= e($c['current_hp']) ?></b> / <?= e($c['max_hp']) ?> HP<?= $c['temp_hp'] ? ' + ' . e($c['temp_hp']) . ' temp' : '' ?></span>
        <span><b><?= e($c['armor_class']) ?></b> AC</span>
      </span>
      <progress class="hp" max="<?= e($c['max_hp']) ?>" value="<?= e($c['current_hp']) ?>" aria-hidden="true"></progress>
    </a>
  </li>
<?php endforeach ?>
</ul>
<?php endif;
page_bottom();
