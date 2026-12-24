<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

// The creatures this user has made. Campaigns use copies of them.
$user = require_login();
$creatures = list_creatures((int) $user['id']);

page_top('Your creatures', $user);
?>
<div class="title-row">
  <h1>Your creatures</h1>
  <?php if ($creatures): ?><a class="button primary" href="edit.php?creature=1">New creature</a><?php endif ?>
</div>
<?php if (!$creatures): ?>
<div class="panel empty">
  <p>No creatures yet. Make monsters with attacks, spells and a picture, then add them to campaigns from GM mode.</p>
  <a class="button primary" href="edit.php?creature=1">New creature</a>
</div>
<?php else: ?>
<p class="muted">Add them to a campaign from its GM mode. Each one you add is a copy, so changes here don’t reach creatures that are already in a campaign.</p>
<ul class="roster">
<?php foreach ($creatures as $c): ?>
  <li>
    <a href="edit.php?id=<?= e($c['id']) ?>">
      <span class="roster-head">
        <?= portrait_html($c['portrait'], $c['name']) ?>
        <span>
          <span class="roster-name"><?= e($c['name']) ?></span>
          <span class="muted"><?= e(trim("Challenge {$c['level']} {$c['species']}")) ?></span>
        </span>
      </span>
      <span class="roster-stats">
        <span><b><?= e($c['max_hp']) ?></b> HP</span>
        <span><b><?= e($c['armor_class']) ?></b> AC</span>
      </span>
    </a>
  </li>
<?php endforeach ?>
</ul>
<?php endif;
page_bottom();
