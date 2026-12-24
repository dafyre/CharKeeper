<?php
// Everything the character whose turn it is can do. A player waiting for their turn can still react.
$me = $state['turn'];
$c = $fighters[$me];
$stats = derived_stats($c);
$foe = $names[1 - $me];
$ownAttacks = own_attacks($c);
$otherSpells = $c['spell_ability'] ? other_spells($c) : [];
$slotsLeft = array_filter($state['sides'][$me]['slots'], fn($slot) => $slot['used'] < $slot['total']);

// Start each form from what was typed if it had a problem, or else from this character's last choice.
$last = [];
foreach ($events as $event) {
    if ($event['actor'] === $me && isset($event['choice'])) {
        $last[$event['type']] ??= [$event['type'] => $event['choice']] + ($event['choices'] ?? []);
    }
}
$was = fn(string $form, string $field): string => $error && input('do') === $form ? input($field) : (string) ($last[$form][$field] ?? '');
$options = function (array $choices, string $selected, array $healing = []): void {
    foreach ($choices as $value => $label) {
        echo '<option value="', e($value), '"', (string) $value === $selected ? ' selected' : '', in_array($value, $healing, true) ? ' data-heals' : '', '>', e($label), '</option>';
    }
};
// A healing spell starts with healing. healing.js does the same when another spell is chosen.
$healingSpells = array_keys(array_filter($otherSpells, fn($spell) => !empty($spell['heals'])));
$healsFirst = in_array(array_key_first($otherSpells), $healingSpells, true);
$attackLabels = fn(array $attacks): array => array_map(
    fn($attack) => $attack['name'] . ' (' . rtrim(implode(', ', attack_line($attack, $stats)), ', ') . ')',
    $attacks
);
$slotChoices = ['' => 'If needed'] + array_combine(array_keys($slotsLeft), array_map(fn($level) => "Level $level", array_keys($slotsLeft)));
?>
<section class="panel turn">
<?php if ($mine !== null && $mine !== $me): ?>
  <h2>Waiting for <?= e($players[$me]) ?></h2>
  <p class="muted">It’s <?= e($names[$me]) ?>’s turn. This page updates by itself when they act.</p>
<?php else: ?>
  <div class="title-row">
    <h2><?= $mine === null ? e($names[$me]) . '’s turn' : 'Your turn' ?></h2>
    <?php $actionForm('turn') ?>
      <button name="do" value="turn">End turn</button>
    </form>
  </div>

  <h3>Attack <?= e($foe) ?></h3>
  <?php $actionForm('attack', 'fight-form') ?>
    <label class="wide">Attack
      <select name="attack">
        <?php if ($ownAttacks): ?><optgroup label="<?= $mine === null ? 'Their' : 'Your' ?> attacks"><?php $options($attackLabels($ownAttacks), $was('attack', 'attack')) ?></optgroup><?php endif ?>
        <optgroup label="<?= $ownAttacks ? 'Other attacks' : 'Attacks' ?>"><?php $options($attackLabels(general_attacks($c)), $was('attack', 'attack')) ?></optgroup>
      </select>
    </label>
    <label>Dice<select name="mode"><?php $options(ROLL_MODES, $was('attack', 'mode')) ?></select></label>
    <label>Attack d20<input type="number" name="d20" min="1" max="20" inputmode="numeric" placeholder="Roll for me" value="<?= e($was('attack', 'd20')) ?>"></label>
    <label>Extra to hit<input type="number" name="extra" min="-50" max="50" placeholder="0" value="<?= e($was('attack', 'extra')) ?>"></label>
    <label>Damage if it hits<input name="damage" maxlength="30" autocomplete="off" placeholder="Roll for me" value="<?= e($was('attack', 'damage')) ?>"></label>
    <label>Extra damage<input name="extra_damage" maxlength="30" autocomplete="off" placeholder="e.g. 2d6" value="<?= e($was('attack', 'extra_damage')) ?>"></label>
    <?php if ($slotsLeft): ?>
    <label>Spell slot<select name="slot"><?php $options($slotChoices, $was('attack', 'slot')) ?></select></label>
    <?php endif ?>
    <button name="do" value="attack" class="primary">Attack</button>
  </form>

  <?php if ($otherSpells): ?>
  <h3>Cast another spell</h3>
  <?php $actionForm('spell', 'fight-form') ?>
    <label class="wide">Spell
      <select name="spell"><?php $options(array_map('spell_line', $otherSpells), $was('spell', 'spell'), $healingSpells) ?></select>
    </label>
    <label class="wide">Effect<select name="effect"><?php $options(SPELL_EFFECTS, $was('spell', 'effect') ?: ($healsFirst ? 'heal' : '')) ?></select></label>
    <label>Saving throw<select name="save"><?php $options(ABILITIES, $was('spell', 'save') ?: 'dex') ?></select></label>
    <label>Save dice<select name="mode"><?php $options(ROLL_MODES, $was('spell', 'mode')) ?></select></label>
    <?php if ($mine === null): ?>
    <label>Save d20<input type="number" name="d20" min="1" max="20" inputmode="numeric" placeholder="Roll for me" value="<?= e($was('spell', 'd20')) ?>"></label>
    <?php endif ?>
    <label>Extra to save<input type="number" name="extra" min="-50" max="50" placeholder="0" value="<?= e($was('spell', 'extra')) ?>"></label>
    <label>Amount<input name="amount" maxlength="30" autocomplete="off" placeholder="Roll for me" value="<?= e($was('spell', 'amount')) ?>"></label>
    <?php if ($slotsLeft): ?>
    <label>Spell slot<select name="slot"><?php $options($slotChoices, $was('spell', 'slot')) ?></select></label>
    <?php endif ?>
    <button name="do" value="spell" class="primary">Cast</button>
  </form>
  <?php elseif ($c['spells'] && !$c['spell_ability']): ?>
  <p class="muted roll-hint">To cast <?= e($names[$me]) ?>’s spells, choose a spellcasting ability on their sheet, then start a new encounter.</p>
  <?php endif ?>

<?php endif ?>
  <details data-key="adjust"<?= $error && input('do') === 'adjust' ? ' open' : '' ?>>
    <summary><?= $mine !== null && $mine !== $me ? 'Reactions and anything else' : 'Potions, features and anything else' ?></summary>
    <?php $actionForm('adjust', 'fight-form') ?>
      <label>Who<select name="target"><?php $options($names, $was('adjust', 'target') !== '' ? $was('adjust', 'target') : (string) ($mine ?? $me)) ?></select></label>
      <label>Change<select name="effect"><?php $options(ADJUSTMENTS, $was('adjust', 'effect') ?: 'heal') ?></select></label>
      <label>Amount<input name="amount" maxlength="30" autocomplete="off" placeholder="e.g. 2d4+2" required value="<?= e($was('adjust', 'amount')) ?>"></label>
      <label class="wide">What was it?<input name="label" maxlength="80" placeholder="Healing potion" value="<?= e($was('adjust', 'label')) ?>"></label>
      <button name="do" value="adjust">Apply</button>
    </form>
  </details>
</section>
