<?php $diceLeft = $c['level'] - $c['hit_dice_used']; ?>
<div class="hp-readout">
  <div class="hp-numbers">
    <span class="hp-now"><?= e($c['current_hp']) ?></span>
    <span class="hp-max">/ <?= e($c['max_hp']) ?> hit points</span>
    <?php if ($c['temp_hp']): ?><span class="hp-temp">+ <?= e($c['temp_hp']) ?> temporary</span><?php endif ?>
  </div>
  <progress class="hp" max="<?= e($c['max_hp']) ?>" value="<?= e($c['current_hp']) ?>" aria-label="Hit points"></progress>
</div>
<form class="play hp-form" method="post" action="play.php">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= e($c['id']) ?>">
  <input id="hp-amount" type="number" name="amount" min="0" max="9999" inputmode="numeric" placeholder="0" aria-label="Hit point amount" required>
  <button name="do" value="damage" class="danger">Damage</button>
  <button name="do" value="heal" class="primary">Heal</button>
  <button name="do" value="temp">Set temp</button>
</form>
<form class="play vitals-more" method="post" action="play.php">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= e($c['id']) ?>">
<?php if ($c['current_hp'] === 0): ?>
  <div class="death">
    <?php foreach (['success' => 'successes', 'failure' => 'failures'] as $kind => $plural): ?>
    <span class="pips <?= $kind ?>">
      <span class="pip-label">Death save <?= $plural ?></span>
      <?php for ($i = 1; $i <= 3; $i++): $on = $i <= $c["death_$plural"]; ?>
      <button name="do" value="death_<?= $kind ?>:<?= $on ? -1 : 1 ?>" class="pip<?= $on ? ' on' : '' ?>" aria-label="<?= $on ? 'Remove' : 'Add' ?> a death save <?= $kind ?>"></button>
      <?php endfor ?>
    </span>
    <?php endforeach ?>
  </div>
<?php endif ?>
  <div class="rest-row">
    <span class="dice-left"><b><?= e($diceLeft) ?></b> of <?= e($c['level']) ?> d<?= e($c['hit_die']) ?> hit dice left</span>
    <button name="do" value="hit_die" <?= $diceLeft < 1 ? 'disabled' : '' ?>>Roll a hit die</button>
    <?php if ($c['hit_dice_used']): ?><button name="do" value="restore_hit_die" class="quiet">Restore one</button><?php endif ?>
    <button name="do" value="long_rest">Long rest</button>
    <button name="do" value="inspiration" aria-pressed="<?= $c['inspiration'] ? 'true' : 'false' ?>" class="toggle">Inspiration</button>
  </div>
</form>
