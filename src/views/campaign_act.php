<?php
// Attacks, spells and healing items for the character whose turn it is, $current. $fighters are the ones this page can show.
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
$own = own_attacks($sheet);
$spells = $sheet['spell_ability'] ? other_spells($sheet) : [];
$healingSpells = array_keys(array_filter($spells, fn($spell) => !empty($spell['heals'])));
$items = array_filter(array_column($sheet['items'] ?? [], null, 'id'), fn($item) => $item['healing'] !== '' && $item['quantity'] > 0);
// The first choice on the list is the one selected. If it heals, start with healing. healing.js does the same when it changes.
$healsFirst = !$own && in_array(array_key_first($spells), $healingSpells, true);
$slotsLeft = array_keys(array_filter($sheet['slots'], fn($slot) => $slot['used'] < $slot['total']));
$options = function (array $choices, string $prefix = '', string $selected = '', array $healing = []): void {
    foreach ($choices as $value => $label) {
        echo '<option value="', e($prefix . $value), '"', (string) $value === $selected ? ' selected' : '', in_array($value, $healing, true) ? ' data-heals' : '', '>', e($label), '</option>';
    }
};
if ($sheet['current_hp'] === 0): ?>
<p class="roll-hint"><?= e($sheet['name']) ?> is down.<?php if ($current['mine']): ?> Roll a death save on <a href="character.php?id=<?= e($sheet['id']) ?>">your sheet</a>, then end your turn.<?php endif ?></p>
<?php return; endif ?>
<?php $form("act-{$current['key']}", 'fight-form act-form') ?>
  <input type="hidden" name="turn" value="<?= e($campaign['turn']) ?>">
  <input type="hidden" name="round" value="<?= e($campaign['round']) ?>">
  <label class="wide">Target<select name="target" data-keep data-self="<?= e($current['key']) ?>" data-foe="<?= e($firstTarget) ?>">
    <?php foreach (array_filter($targets) as $label => $group): ?><optgroup label="<?= $label ?>"><?php $options($group, '', $healsFirst ? $current['key'] : $firstTarget) ?></optgroup><?php endforeach ?>
  </select></label>
  <label class="wide">Attack, spell or item<select name="what" data-keep>
    <?php if ($own): ?><optgroup label="Attacks"><?php $options($attackLabels($own), 'attack:') ?></optgroup><?php endif ?>
    <?php if ($spells): ?><optgroup label="Other spells"><?php $options(array_map('spell_line', $spells), 'spell:', '', $healingSpells) ?></optgroup><?php endif ?>
    <optgroup label="Anyone can"><?php $options($attackLabels(general_attacks($sheet)), 'attack:') ?></optgroup>
    <?php if ($items): ?><optgroup label="Items"><?php $options(array_map(fn($item) => "{$item['name']} (heals {$item['healing']}, {$item['quantity']} left)", $items), 'item:', '', array_keys($items)) ?></optgroup><?php endif ?>
  </select></label>
  <label class="for-attack">Your d20<input type="number" name="d20" min="1" max="20" inputmode="numeric" placeholder="Roll for me"></label>
  <label class="wide for-spell">Effect<select name="effect" data-keep><?php $options(['heal' => 'Heals the target'] + SPELL_EFFECTS, '', $healsFirst ? 'heal' : 'half') ?></select></label>
  <label class="for-spell for-save">Their save<select name="save" data-keep><?php $options(ABILITIES, '', 'dex') ?></select></label>
  <label><span class="for-attack">Your damage dice</span><span class="not-attack">Total on your dice</span><input name="amount" maxlength="30" placeholder="Roll for me"></label>
  <button name="do" value="act" class="primary"><span class="for-attack">Attack</span><span class="for-spell">Cast</span><span class="for-item">Use</span></button>
  <p class="muted act-hint for-attack">Type what your dice show and CharKeeper adds your bonuses, or leave them blank to roll here.</p>
  <details data-key="act-more" class="not-item">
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
