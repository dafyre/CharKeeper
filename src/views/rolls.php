<?php if (!$rolls): ?>
<p class="muted roll-log">Rolls you record show up here.</p>
<?php else: ?>
<ul class="roll-log">
<?php foreach (array_slice($rolls, 0, RECENT_ROLLS) as $roll):
    $isAttack = $roll['kind'] === 'attack';
    $needsDamage = $isAttack && $roll['damage'] === null && $roll['outcome'] !== 0;
    ?>
  <li<?= !$needsDamage && $roll['outcome'] !== null ? ' class="settled"' : '' ?>>
    <?php require __DIR__ . '/roll_line.php' ?>
    <form class="play roll-actions" method="post" action="play.php">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= e($c['id']) ?>">
      <input type="hidden" name="roll_id" value="<?= e($roll['id']) ?>">
      <?php if ($needsDamage): ?>
      <input type="number" name="damage" min="0" max="9999" inputmode="numeric" placeholder="Damage" aria-label="Damage for <?= e($roll['label']) ?>" required>
      <button name="do" value="roll_damage_typed">Save damage</button>
      <?php if (parse_dice($roll['damage_dice']) !== null): ?>
      <button name="do" value="roll_damage" formnovalidate>Roll <?= is_critical($roll) ? 'critical ' : '' ?>damage</button>
      <?php endif ?>
      <?php endif ?>
      <?php if ($roll['outcome'] === null): ?>
      <button name="do" value="roll_outcome:1" formnovalidate><?= $isAttack ? 'Hit' : 'Success' ?></button>
      <button name="do" value="roll_outcome:-1" formnovalidate><?= $isAttack ? 'Miss' : 'Failure' ?></button>
      <?php endif ?>
      <button name="do" value="roll_remove" class="quiet remove" formnovalidate aria-label="Remove <?= e($roll['label']) ?> roll">Remove</button>
    </form>
  </li>
<?php endforeach ?>
</ul>
<?php if (count($rolls) > RECENT_ROLLS): ?><p><a href="rolls.php?id=<?= e($c['id']) ?>">See all rolls</a></p><?php endif ?>
<?php endif ?>
