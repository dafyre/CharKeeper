<form class="play roll-form" id="roll-form" method="post" action="play.php">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= e($c['id']) ?>">
  <label class="wide">Attack or saving throw
    <select name="what">
      <?php if ($ownAttacks): ?>
      <optgroup label="Your attacks">
        <?php foreach ($ownAttacks as $key => $attack): ?><option value="attack:<?= e($key) ?>"><?= e($attack['name']) ?> (<?= signed(attack_bonus($attack, $stats)) ?>)</option><?php endforeach ?>
      </optgroup>
      <?php endif ?>
      <optgroup label="<?= $ownAttacks ? 'Other attacks' : 'Attacks' ?>">
        <?php foreach (general_attacks($c) as $key => $attack): ?><option value="attack:<?= $key ?>"><?= e($attack['name']) ?> (<?= signed(attack_bonus($attack, $stats)) ?>)</option><?php endforeach ?>
      </optgroup>
      <optgroup label="Saving throws">
        <?php foreach (ABILITIES as $a => $label): ?><option value="save:<?= $a ?>"><?= $label ?> save (<?= signed($stats['saves'][$a]) ?>)</option><?php endforeach ?>
        <option value="death">Death save</option>
      </optgroup>
    </select>
  </label>
  <label>Dice
    <select name="mode"><?php foreach (ROLL_MODES as $mode => $label): ?><option value="<?= $mode ?>"><?= $label ?></option><?php endforeach ?></select>
  </label>
  <label>Your d20<input type="number" name="d20" min="1" max="20" inputmode="numeric" placeholder="Roll for me"></label>
  <label>Extra bonus<input type="number" name="extra" min="-50" max="50" placeholder="0"></label>
  <label><span id="target-label">AC or DC</span><input type="number" name="target" min="0" max="99" inputmode="numeric" placeholder="Unknown"></label>
  <button name="do" value="roll" class="primary wide">Record roll</button>
</form>
<?php if ($c['spells'] && !$c['spell_ability']): ?>
<p class="muted roll-hint">To roll attacks with your spells, <a href="edit.php?id=<?= e($c['id']) ?>">choose a spellcasting ability</a>.</p>
<?php elseif (!$ownAttacks): ?>
<p class="muted roll-hint">To roll with a specific weapon or spell and its damage dice, <a href="edit.php?id=<?= e($c['id']) ?>">add it to your character</a>.</p>
<?php endif ?>
