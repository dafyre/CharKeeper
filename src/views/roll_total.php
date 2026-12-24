<?php
// The d20 part of one roll, $roll: total, what it was made of, and the outcome.
$total = $roll['natural_roll'] + $roll['modifier'];
$success = $roll['outcome'] === null ? null : (bool) $roll['outcome'];
?>
  <span class="roll-total"><b><?= $total ?></b> <span class="muted">(<?= e($roll['natural_roll']) ?><?= $roll['modifier'] ? ' ' . signed((int) $roll['modifier']) : '' ?>)<?php
    if ($roll['mode'] !== 'normal') {
        echo ' ' . e($roll['mode']) . ($roll['dropped_roll'] !== null ? ', dropped ' . e($roll['dropped_roll']) : '');
    }
    if ($roll['target'] !== null) {
        echo ' vs ' . ($roll['kind'] === 'attack' ? 'AC ' : 'DC ') . e($roll['target']);
    }
  ?></span></span>
  <?php if ($success !== null): ?><span class="outcome<?= $success ? '' : ' bad' ?>"><?= outcome_label($roll['kind'], $success, (int) $roll['natural_roll']) ?></span><?php endif ?>
