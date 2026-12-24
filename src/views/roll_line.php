<?php
// One recorded roll, $roll, as text.
?>
<div class="roll-line">
  <span class="roll-label"><?= e($roll['label']) ?></span>
  <?php require __DIR__ . '/roll_total.php' ?>
  <?php if ($roll['damage'] !== null): ?><span><b><?= e($roll['damage']) ?></b> damage</span><?php endif ?>
  <time datetime="<?= gmdate('c', (int) $roll['rolled_at']) ?>"><?= gmdate('M j, H:i', (int) $roll['rolled_at']) ?> UTC</time>
</div>
