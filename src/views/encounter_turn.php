<?php
// Everything the character whose turn it is can do.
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
$options = function (array $choices, string $selected): void {
    foreach ($choices as $value => $label) {
        echo '<option value="', e($value), '"', (string) $value === $selected ? ' selected' : '', '>', e($label), '</option>';
    }
};
$attackLabels = fn(array $attacks): array => array_map(
    fn($attack) => $attack['name'] . ' (' . rtrim(implode(', ', attack_line($attack, $stats)), ', ') . ')',
    $attacks
);
$slotChoices = ['' => 'If needed'] + array_combine(array_keys($slotsLeft), array_map(fn($level) => "Level $level", array_keys($slotsLeft)));
$formStart = function () use ($id, $encounter): void { ?>
  <form class="fight-form" method="post" action="encounter.php?id=<?= e($id) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="after" value="<?= e($encounter['last_id']) ?>">
<?php };
?>
<section class="panel turn">
  <div class="title-row">
    <h2><?= e($names[$me]) ?>’s turn</h2>
    <form method="post" action="encounter.php?id=<?= e($id) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="after" value="<?= e($encounter['last_id']) ?>">
      <button name="do" value="turn">End turn</button>
    </form>
  </div>

  <h3>Attack <?= e($foe) ?></h3>
  <?php $formStart() ?>
    <label class="wide">Attack
      <select name="attack">
        <?php if ($ownAttacks): ?><optgroup label="Their attacks"><?php $options($attackLabels($ownAttacks), $was('attack', 'attack')) ?></optgroup><?php endif ?>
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
  <?php $formStart() ?>
    <label class="wide">Spell
      <select name="spell"><?php $options(array_map(fn($spell) => $spell['name'] . ' (' . ($spell['level'] ? "level {$spell['level']}" : 'cantrip') . ($spell['damage'] !== '' ? ", {$spell['damage']}" : '') . ')', $otherSpells), $was('spell', 'spell')) ?></select>
    </label>
    <label class="wide">Effect<select name="effect"><?php $options(SPELL_EFFECTS, $was('spell', 'effect')) ?></select></label>
    <label>Saving throw<select name="save"><?php $options(ABILITIES, $was('spell', 'save') ?: 'dex') ?></select></label>
    <label>Save dice<select name="mode"><?php $options(ROLL_MODES, $was('spell', 'mode')) ?></select></label>
    <label>Save d20<input type="number" name="d20" min="1" max="20" inputmode="numeric" placeholder="Roll for me" value="<?= e($was('spell', 'd20')) ?>"></label>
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

  <details<?= $error && input('do') === 'adjust' ? ' open' : '' ?>>
    <summary>Potions, features and anything else</summary>
    <?php $formStart() ?>
      <label>Who<select name="target"><?php $options($names, $was('adjust', 'target') !== '' ? $was('adjust', 'target') : (string) $me) ?></select></label>
      <label>Change<select name="effect"><?php $options(ADJUSTMENTS, $was('adjust', 'effect') ?: 'heal') ?></select></label>
      <label>Amount<input name="amount" maxlength="30" autocomplete="off" placeholder="e.g. 2d4+2" required value="<?= e($was('adjust', 'amount')) ?>"></label>
      <label class="wide">What was it?<input name="label" maxlength="80" placeholder="Healing potion" value="<?= e($was('adjust', 'label')) ?>"></label>
      <button name="do" value="adjust">Apply</button>
    </form>
  </details>
</section>
