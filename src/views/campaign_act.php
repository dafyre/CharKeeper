<?php
// Attacks and spells for the character whose turn it is, $current. $fighters are the ones this page can show.
$sheet = fighter_sheet($current);
$stats = derived_stats($sheet);
$targets = ['Creatures' => [], 'Characters' => []];
foreach ($order as $key) {
    if (isset($fighters[$key])) {
        $f = $fighters[$key];
        $targets[$f['is_character'] ? 'Characters' : 'Creatures'][$key] = $f['name']
            . ($key === $current['key'] ? ' (self, for healing)' : '') . ($f['current_hp'] === 0 ? ' (down)' : '');
    }
}
// Start with someone on the other side who is still standing.
$firstTarget = array_values(array_filter($order, fn($key) => isset($fighters[$key]) && $fighters[$key]['is_character'] !== $current['is_character'] && $fighters[$key]['current_hp'] > 0))[0] ?? '';
$attackLabels = fn(array $attacks): array => array_map(
    fn($attack) => $attack['name'] . ' (' . rtrim(implode(', ', attack_line($attack, $stats)), ', ') . ')',
    $attacks
);
$spells = array_map(
    fn($spell) => $spell['name'] . ' (' . ($spell['level'] ? "level {$spell['level']}" : 'cantrip') . ($spell['damage'] !== '' ? ", {$spell['damage']}" : '') . ')',
    $sheet['spell_ability'] ? other_spells($sheet) : []
);
$slotsLeft = array_keys(array_filter($sheet['slots'], fn($slot) => $slot['used'] < $slot['total']));
$options = function (array $choices, string $prefix = '', string $selected = ''): void {
    foreach ($choices as $value => $label) {
        echo '<option value="', e($prefix . $value), '"', (string) $value === $selected ? ' selected' : '', '>', e($label), '</option>';
    }
};
if ($sheet['current_hp'] === 0): ?>
<p class="roll-hint"><?= e($sheet['name']) ?> is down.<?php if ($current['mine']): ?> Roll a death save on <a href="character.php?id=<?= e($sheet['id']) ?>">your sheet</a>, then end your turn.<?php endif ?></p>
<?php return; endif ?>
<?php $form("act-{$current['key']}", 'fight-form act-form') ?>
  <input type="hidden" name="turn" value="<?= e($campaign['turn']) ?>">
  <input type="hidden" name="round" value="<?= e($campaign['round']) ?>">
  <label class="wide">Target<select name="target" data-keep>
    <?php foreach (array_filter($targets) as $label => $group): ?><optgroup label="<?= $label ?>"><?php $options($group, '', $firstTarget) ?></optgroup><?php endforeach ?>
  </select></label>
  <label class="wide">Attack or spell<select name="what" data-keep>
    <?php if ($own = own_attacks($sheet)): ?><optgroup label="Attacks"><?php $options($attackLabels($own), 'attack:') ?></optgroup><?php endif ?>
    <?php if ($spells): ?><optgroup label="Other spells"><?php $options($spells, 'spell:') ?></optgroup><?php endif ?>
    <optgroup label="Anyone can"><?php $options($attackLabels(general_attacks($sheet)), 'attack:') ?></optgroup>
  </select></label>
  <label class="for-attack">Your d20<input type="number" name="d20" min="1" max="20" inputmode="numeric" placeholder="Roll for me"></label>
  <label class="wide for-spell">Effect<select name="effect" data-keep><?php $options(['heal' => 'Heals the target'] + SPELL_EFFECTS, '', 'half') ?></select></label>
  <label class="for-spell for-save">Their save<select name="save" data-keep><?php $options(ABILITIES, '', 'dex') ?></select></label>
  <label><span class="for-attack">Your damage dice</span><span class="for-spell">Total on your dice</span><input name="amount" maxlength="30" placeholder="Roll for me"></label>
  <button name="do" value="act" class="primary"><span class="for-attack">Attack</span><span class="for-spell">Cast</span></button>
  <p class="muted act-hint for-attack">Type what your dice show and CharKeeper adds your bonuses, or leave them blank to roll here.</p>
  <details data-key="act-more">
    <summary>Advantage, bonuses and spell slots</summary>
    <div>
      <label>Dice<select name="mode"><?php $options(ROLL_MODES) ?></select></label>
      <label class="for-attack">Extra to hit<input type="number" name="extra" min="-50" max="50" placeholder="0"></label>
      <label class="for-attack">Extra damage<input name="extra_damage" maxlength="30" placeholder="e.g. 2d6"></label>
      <?php if ($sheet['slots']): ?>
      <label>Spell slot<select name="slot"><option value="">If needed</option><?php foreach ($slotsLeft as $level): ?><option value="<?= $level ?>">Level <?= $level ?></option><?php endforeach ?><option value="none">Already spent</option></select></label>
      <?php endif ?>
    </div>
  </details>
</form>
<?php if ($sheet['spells'] && !$sheet['spell_ability']): ?><p class="muted roll-hint">To cast <?= e($sheet['name']) ?>’s spells, choose a spellcasting ability on the Edit page<?= $current['is_character'] ? '' : ', then add the creature again' ?>.</p><?php endif ?>
