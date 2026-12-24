<form class="play roll-form" id="roll-form" method="post" action="play.php">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= e($c['id']) ?>">
  <label class="wide">Roll for
    <select name="what">
      <?php if ($c['attacks']): ?>
      <optgroup label="Attacks">
        <?php foreach ($c['attacks'] as $attack): ?><option value="attack:<?= e($attack['id']) ?>"><?= e($attack['name']) ?> (<?= signed(attack_bonus($attack, $stats)) ?>)</option><?php endforeach ?>
      </optgroup>
      <?php endif ?>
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
