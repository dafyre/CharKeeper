<?php
// One thing that happened in an encounter, $event. $names holds both names.
$actor = $names[$event['actor']];
if ($event['type'] === 'turn'): ?>
Round <?= e($event['round']) ?>: <?= e($actor) ?>’s turn
<?php elseif ($event['type'] === 'start'): ?>
Round 1: <?= e($actor) ?> goes first. <span class="muted">Initiative: <?php
    foreach ($event['initiative'] as $i => $roll) {
        echo $i ? ', ' : '', e($names[$i]), ' <b>', $roll['natural_roll'] + $roll['modifier'], '</b> (', $roll['natural_roll'], $roll['modifier'] ? ' ' . signed($roll['modifier']) : '', ')';
    }
?></span>
<?php elseif ($event['type'] === 'forfeit'): ?>
<div class="roll-line"><span class="roll-label"><?= e($actor) ?> forfeits</span> <span class="outcome"><?= e($names[$event['winner']]) ?> wins</span></div>
<?php else: ?>
<div class="roll-line">
  <?php if ($event['type'] === 'adjust'): ?>
  <span class="roll-label"><?= $mine === null ? '' : e($actor) . ': ' ?><?= e($event['label'] !== '' ? $event['label'] : 'Adjustment') ?></span>
  <?php else: ?>
  <span class="roll-label"><?= e($actor) ?>: <?= e($event['label']) ?></span>
  <?php endif ?>
  <?php if (!empty($event['slot'])): ?><span class="tag">Level <?= e($event['slot']) ?> slot</span><?php endif ?>
  <?php if (!empty($event['roll'])): $roll = $event['roll']; ?>
    <?php if ($roll['kind'] === 'save'): ?><span><?= e($names[$event['target']]) ?>’s <?= ABILITIES[$roll['ability']] ?> save</span><?php endif ?>
    <?php require __DIR__ . '/roll_total.php' ?>
  <?php endif ?>
  <?php if ($event['amount'] !== null): ?>
  <span><?= match ($event['effect']) {
      'damage' => '<b>' . e($event['amount']) . '</b> damage to ' . e($names[$event['target']]),
      'heal'   => e($names[$event['target']]) . ' heals <b>' . e($event['amount']) . '</b>',
      'temp'   => e($names[$event['target']]) . ' has <b>' . e($event['amount']) . '</b> temporary HP',
  } ?></span>
  <?php endif ?>
  <?php if ($mine !== null && !empty($event['by_hand'])): ?><span class="muted">Typed in: <?= e(implode(', ', $event['by_hand'])) ?></span><?php endif ?>
  <?php if ($event['winner'] !== null): ?><span class="outcome"><?= e($names[$event['winner']]) ?> wins</span><?php endif ?>
</div>
<?php endif ?>
