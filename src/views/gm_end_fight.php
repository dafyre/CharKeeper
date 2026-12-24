<?php
// Ends the fight, with rewards for the characters who survived it.
$survivors = fight_survivors($fighters);
$itemRow = function (int $i) use ($survivors): void { ?>
    <fieldset class="reward">
      <legend class="sr">Item <?= $i + 1 ?></legend>
      <label class="wide">Item<input name="items[<?= $i ?>][name]" maxlength="80"></label>
      <label>Quantity<input type="number" name="items[<?= $i ?>][quantity]" min="1" max="65535" value="1"></label>
      <label>Goes to<select name="items[<?= $i ?>][for]">
        <?php if (count($survivors) > 1): ?><option value="">Choose</option><?php endif ?>
        <?php foreach ($survivors as $key => $f): ?><option value="<?= $key ?>"><?= e($f['name']) ?></option><?php endforeach ?>
        <?php if (count($survivors) > 1): ?><option value="all">Everyone, this many each</option><?php endif ?>
      </select></label>
      <label>Healing dice<input name="items[<?= $i ?>][healing]" maxlength="30" placeholder="If it heals"></label>
      <label class="wide">Notes<input name="items[<?= $i ?>][notes]" maxlength="255"></label>
    </fieldset>
<?php };
?>
  <details class="end-fight" data-key="end">
    <summary>End fight</summary>
    <?php $form('end') ?>
      <?php if ($survivors): ?>
      <p class="muted">Rewards are optional, and go to the characters ticked here. Players see them in the table log.</p>
      <fieldset class="survivors">
        <legend>Survivors</legend>
        <?php foreach ($survivors as $key => $f): ?>
        <label class="check"><input type="checkbox" name="survivor[<?= $key ?>]" checked> <?= e($f['name']) ?><?= $f['current_hp'] === 0 ? ' <span class="muted">(down)</span>' : '' ?></label>
        <?php endforeach ?>
      </fieldset>
      <div class="inline-form">
        <label>Experience<input type="number" name="xp" min="0" max="<?= NUMBER_FIELDS['xp'][2] ?>" placeholder="0"></label>
        <label>How to share experience<select name="xp_for"><option value="split">Split evenly</option><option value="each">Each gets this much</option></select></label>
      </div>
      <div class="reward coin-reward">
        <?php foreach (COINS as $coin => $label): ?>
        <label><?= $label ?><input type="number" name="<?= $coin ?>" min="0" max="<?= MAX_COINS ?>" placeholder="0"></label>
        <?php endforeach ?>
        <label>How to share coins<select name="coins_for"><option value="split">Split evenly</option><option value="each">Each gets this much</option></select></label>
      </div>
      <?php for ($i = 0; $i < 2; $i++) $itemRow($i) ?>
      <details data-key="end-more">
        <summary>More items</summary>
        <?php for (; $i < REWARD_ITEMS; $i++) $itemRow($i) ?>
      </details>
      <?php else: ?>
      <p class="muted">No characters survived this fight, so there is nobody to reward.</p>
      <?php endif ?>
      <button name="do" value="end_fight" class="primary">End fight</button>
    </form>
  </details>
