<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$user = require_login();
$c = find_character((int) $user['id'], (int) input('id', $_GET));
if ($c === null) {
    fail(404, 'Character not found', 'It may have been deleted, or it belongs to someone else.');
}
$page = max(1, min(1000000, (int) input('page', $_GET)));
$rolls = list_rolls($c['id'], ROLLS_PER_PAGE + 1, ($page - 1) * ROLLS_PER_PAGE);
$url = 'rolls.php?id=' . $c['id'] . '&page=';

page_top($c['name'] . ' rolls', $user, ['times.js']);
?>
<div class="title-row">
  <h1>Rolls for <?= e($c['name']) ?></h1>
  <a class="button" href="character.php?id=<?= e($c['id']) ?>">Back to sheet</a>
</div>
<section class="panel">
<?php if (!$rolls): ?>
  <p>No rolls here.</p>
<?php else: ?>
  <ul class="roll-log">
  <?php foreach (array_slice($rolls, 0, ROLLS_PER_PAGE) as $roll): ?>
    <li><?php require dirname(__DIR__) . '/src/views/roll_line.php' ?></li>
  <?php endforeach ?>
  </ul>
<?php endif ?>
</section>
<nav class="pager" aria-label="Pages">
  <?php if ($page > 1): ?><a class="button" href="<?= e($url . ($page - 1)) ?>">Newer</a><?php endif ?>
  <?php if (count($rolls) > ROLLS_PER_PAGE): ?><a class="button" href="<?= e($url . ($page + 1)) ?>">Older</a><?php endif ?>
</nav>
<?php
page_bottom();
