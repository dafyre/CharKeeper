<?php
$numberInput = function (string $field) use (&$c): string {
    [$label, $min, $max] = NUMBER_FIELDS[$field];
    if ($c['is_creature'] && $field === 'level') {
        [$label, $max] = ['Challenge rating (1 if lower)', MAX_CHALLENGE];
    }
    return '<label>' . e($label) . '<input type="number" name="' . $field . '" value="' . e($c[$field]) . "\" min=\"$min\" max=\"$max\" required></label>";
};
$textInput = function (string $field, string $label, string $extra = '') use (&$c): string {
    return '<label>' . e($label) . '<input name="' . $field . '" value="' . e($c[$field]) . '" maxlength="' . TEXT_FIELDS[$field] . '" autocomplete="off" ' . $extra . '></label>';
};
$abilityOptions = function (?string $selected): string {
    $html = '';
    foreach (ABILITIES as $a => $label) {
        $html .= "<option value=\"$a\"" . ($a === $selected ? ' selected' : '') . ">$label</option>";
    }
    return $html;
};

// Each of these draws one row. They are also used, with blank values, for the
// <template> that edit.js copies when you add a row.
$attackRow = function (string|int $i, array $row) use ($abilityOptions): void { ?>
  <li class="row attack-row">
    <label class="wide">Name<input name="attacks[<?= $i ?>][name]" value="<?= e($row['name']) ?>" maxlength="80"></label>
    <label>Ability<select name="attacks[<?= $i ?>][ability]"><?= $abilityOptions($row['ability']) ?></select></label>
    <label>Damage dice<input name="attacks[<?= $i ?>][damage]" value="<?= e($row['damage']) ?>" maxlength="30" placeholder="1d8"></label>
    <label>Magic bonus<input type="number" name="attacks[<?= $i ?>][bonus]" value="<?= e($row['bonus']) ?>" min="-20" max="20"></label>
    <label class="wide">Damage type, range or notes<input name="attacks[<?= $i ?>][notes]" value="<?= e($row['notes']) ?>" maxlength="120"></label>
    <label class="check"><input type="checkbox" name="attacks[<?= $i ?>][proficient]" value="1" <?= $row['proficient'] ? 'checked' : '' ?>>Proficient</label>
    <button type="button" class="quiet remove">Remove</button>
  </li>
<?php };
$spellRow = function (string|int $i, array $row): void { ?>
  <li class="row spell-row">
    <label class="wide">Name<input name="spells[<?= $i ?>][name]" value="<?= e($row['name']) ?>" maxlength="80"></label>
    <label>Level<select name="spells[<?= $i ?>][level]"><?php for ($l = 0; $l <= 9; $l++): ?><option value="<?= $l ?>"<?= $l === (int) $row['level'] ? ' selected' : '' ?>><?= $l ?: 'Cantrip' ?></option><?php endfor ?></select></label>
    <label>Damage or healing dice<input name="spells[<?= $i ?>][damage]" value="<?= e($row['damage']) ?>" maxlength="30" placeholder="1d10"></label>
    <label class="wide">Notes<input name="spells[<?= $i ?>][notes]" value="<?= e($row['notes']) ?>" maxlength="255"></label>
    <label class="check"><input type="checkbox" name="spells[<?= $i ?>][prepared]" value="1" <?= $row['prepared'] ? 'checked' : '' ?>>Prepared</label>
    <label class="check"><input type="checkbox" name="spells[<?= $i ?>][attack_roll]" value="1" <?= $row['attack_roll'] ? 'checked' : '' ?>>Attack roll</label>
    <label class="check"><input type="checkbox" name="spells[<?= $i ?>][heals]" value="1" <?= $row['heals'] ? 'checked' : '' ?>>Heals</label>
    <button type="button" class="quiet remove">Remove</button>
  </li>
<?php };
$itemRow = function (string|int $i, array $row): void { ?>
  <li class="row item-row">
    <label class="wide">Name<input name="items[<?= $i ?>][name]" value="<?= e($row['name']) ?>" maxlength="80"></label>
    <label>Quantity<input type="number" name="items[<?= $i ?>][quantity]" value="<?= e($row['quantity']) ?>" min="0" max="65535" required></label>
    <label>Healing dice<input name="items[<?= $i ?>][healing]" value="<?= e($row['healing']) ?>" maxlength="30" placeholder="If it heals"></label>
    <label class="wide">Notes<input name="items[<?= $i ?>][notes]" value="<?= e($row['notes']) ?>" maxlength="255"></label>
    <button type="button" class="quiet remove">Remove</button>
  </li>
<?php };
$repeater = function (string $key, string $singular, callable $drawRow, array $blank) use (&$c): void { ?>
  <ul class="rows" data-rows="<?= $key ?>" data-next="<?= count($c[$key]) ?>"><?php foreach ($c[$key] as $i => $row) $drawRow($i, $row) ?></ul>
  <template data-template="<?= $key ?>"><?php $drawRow('__i__', $blank) ?></template>
  <button type="button" data-add="<?= $key ?>">Add <?= $singular ?></button>
<?php };
?>
<h1><?= e($title) ?></h1>
<?php if ($errors): ?>
<div class="error" role="alert">
  <p>Nothing was saved yet. Fix these first:</p>
  <ul><?php foreach (array_unique($errors) as $error): ?><li><?= e($error) ?></li><?php endforeach ?></ul>
</div>
<?php endif ?>

<form method="post" enctype="multipart/form-data" id="edit-form" class="edit" data-new="<?= $id === null ? '1' : '' ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="rewards" value="<?= $rewards ?>">

  <fieldset class="panel">
    <legend>Basics</legend>
    <div class="grid">
      <?= $textInput('name', 'Name', 'required') ?>
      <?php if ($c['is_creature']): ?>
      <?= $textInput('species', 'Kind of creature', 'placeholder="Goblin, undead, beast"') ?>
      <?= $textInput('alignment', 'Alignment', 'list="alignment-list"') ?>
      <?= $numberInput('level') ?>
      <?php else: ?>
      <?= $textInput('class', 'Class', 'list="class-list"') ?>
      <?= $textInput('subclass', 'Subclass') ?>
      <?= $textInput('species', 'Species or race', 'list="species-list"') ?>
      <?= $textInput('background', 'Background') ?>
      <?= $textInput('alignment', 'Alignment', 'list="alignment-list"') ?>
      <?= $numberInput('level') ?>
      <?= $numberInput('xp') ?>
      <?php endif ?>
    </div>
    <?php if ($c['is_creature']): // edit.js and the form reader expect these ?>
    <input type="hidden" name="class" value="">
    <input type="hidden" name="xp" value="0">
    <p class="muted roll-hint">The proficiency bonus comes from the challenge rating.</p>
    <?php endif ?>
  </fieldset>

  <fieldset class="panel">
    <legend>Portrait</legend>
    <?php $current = portrait_url($c['portrait']) !== null ?>
    <p id="portrait-now"><?= $current ? e(find_portrait($c['portrait'])['label'] ?? 'Your own picture') : 'No portrait' ?></p>
    <div class="upload" data-size="<?= PORTRAIT_SIZE ?>">
      <label>Use your own picture<input type="file" name="picture" accept="image/jpeg,image/png,image/webp"></label>
      <p class="error" role="alert" hidden></p>
      <div class="cropper" hidden>
        <canvas width="<?= PORTRAIT_SIZE ?>" height="<?= PORTRAIT_SIZE ?>" class="portrait" tabindex="0" role="img" aria-label="Your picture as it will be cropped. Use the arrow keys to move it."></canvas>
        <div>
          <label>Zoom<input type="range" min="1" max="5" step="0.05" value="1"></label>
          <p class="muted">Drag the picture to choose what shows. It’s saved at <?= PORTRAIT_SIZE ?> by <?= PORTRAIT_SIZE ?> pixels.</p>
          <button type="button">Don’t use this picture</button>
        </div>
      </div>
    </div>
    <details class="portraits">
      <summary>Choose a portrait</summary>
      <label class="check"><input type="radio" name="portrait" value="" data-label="No portrait"<?= $current ? '' : ' checked' ?>> No portrait</label>
      <?php if ($pictures): ?>
      <h3>Your pictures</h3>
      <div class="portrait-grid">
        <?php foreach (array_values($pictures) as $i => $key): $label = 'Your picture ' . (count($pictures) - $i); ?>
        <div>
          <label>
            <input class="sr" type="radio" name="portrait" value="<?= e($key) ?>" data-label="<?= $label ?>"<?= $key === $c['portrait'] ? ' checked' : '' ?>>
            <img class="portrait" src="<?= e(portrait_url($key)) ?>" alt="" width="320" height="320" loading="lazy">
            <?= $label ?>
          </label>
          <label class="check"><input type="checkbox" name="remove_pictures[]" value="<?= e($key) ?>"<?= in_array($key, $removed, true) ? ' checked' : '' ?>>Remove<span class="sr"> <?= $label ?></span></label>
        </div>
        <?php endforeach ?>
      </div>
      <p class="muted">Pictures ticked “Remove” are deleted when you save, from every character and creature that uses them.</p>
      <?php endif ?>
      <?php foreach ($c['is_creature'] ? array_reverse(PORTRAITS, true) : PORTRAITS as $group => $portraits): ?>
      <h3><?= e($group) ?></h3>
      <div class="portrait-grid">
        <?php foreach ($portraits as $key => $portrait): ?>
        <label title="<?= e($portrait['label'] . ', by ' . $portrait['author']) ?>">
          <input class="sr" type="radio" name="portrait" value="<?= e($key) ?>" data-label="<?= e($portrait['label']) ?>"<?= $key === $c['portrait'] ? ' checked' : '' ?>>
          <img class="portrait" src="assets/portraits/<?= e($key) ?>.webp" alt="" width="320" height="320" loading="lazy">
          <?= e($portrait['label']) ?>
        </label>
        <?php endforeach ?>
      </div>
      <?php endforeach ?>
      <p class="muted">Art from The Battle for Wesnoth. <a href="credits.php" target="_blank">Portrait credits</a></p>
    </details>
  </fieldset>

  <fieldset class="panel">
    <legend>Ability scores</legend>
    <div class="grid scores">
    <?php foreach (ABILITIES as $a => $label): ?>
      <div class="score-field">
        <?= $numberInput("score_$a") ?>
        <output data-mod="<?= $a ?>"><?= signed(ability_modifier($c["score_$a"])) ?></output>
        <label class="check"><input type="checkbox" name="saves[<?= $a ?>]" value="1" <?= in_array($a, $c['saves'], true) ? 'checked' : '' ?>>Save proficiency</label>
      </div>
    <?php endforeach ?>
    </div>
  </fieldset>

  <fieldset class="panel">
    <legend>Combat</legend>
    <div class="grid">
      <div class="with-button">
        <?= $numberInput('max_hp') ?>
        <button type="button" id="suggest-hp"<?= $c['is_creature'] ? ' hidden' : '' ?>>Use average</button>
      </div>
      <label<?= $c['is_creature'] ? ' hidden' : '' ?>>Hit die
        <select name="hit_die"><?php foreach (HIT_DICE as $die): ?><option value="<?= $die ?>"<?= $die === $c['hit_die'] ? ' selected' : '' ?>>d<?= $die ?></option><?php endforeach ?></select>
      </label>
      <?= $numberInput('armor_class') ?>
      <?= $numberInput('speed') ?>
      <?= $numberInput('initiative_bonus') ?>
    </div>
  </fieldset>

  <fieldset class="panel">
    <legend>Skills</legend>
    <div class="grid skills">
    <?php foreach (SKILLS as $key => [$label, $ability]): $rank = $c['skills'][$key] ?? 0; ?>
      <label><span><?= $label ?> <span class="muted"><?= strtoupper($ability) ?></span></span>
        <select name="skills[<?= $key ?>]"><?php foreach (['Not proficient', 'Proficient', 'Expertise'] as $value => $text): ?><option value="<?= $value ?>"<?= $value === $rank ? ' selected' : '' ?>><?= $text ?></option><?php endforeach ?></select>
      </label>
    <?php endforeach ?>
    </div>
  </fieldset>

  <fieldset class="panel">
    <legend>Attacks</legend>
    <?php $repeater('attacks', 'attack', $attackRow, ['name' => '', 'ability' => 'str', 'proficient' => 1, 'bonus' => 0, 'damage' => '', 'notes' => '']) ?>
  </fieldset>

  <fieldset class="panel">
    <legend>Spells</legend>
    <div class="grid">
      <label>Spellcasting ability
        <select name="spell_ability"><option value="">None</option><?= $abilityOptions($c['spell_ability']) ?></select>
      </label>
    </div>
    <div class="slot-inputs">
    <?php for ($level = 1; $level <= 9; $level++): ?>
      <label>Level <?= $level ?> slots<input type="number" name="slots[<?= $level ?>]" value="<?= e($c['slots'][$level]['total'] ?? 0) ?>" min="0" max="9"></label>
    <?php endfor ?>
      <button type="button" id="fill-slots"<?= $c['is_creature'] ? ' hidden' : '' ?>>Fill for class and level</button>
    </div>
    <p class="muted">Spells with “Attack roll” ticked are listed with your attacks. Untick it for spells like Shield or Fireball. Tick “Heals” for spells like Cure Wounds, and include your modifier in the dice, such as 2d8+3.</p>
    <?php $repeater('spells', 'spell', $spellRow, ['name' => '', 'level' => 0, 'prepared' => 0, 'attack_roll' => 1, 'heals' => 0, 'damage' => '', 'notes' => '']) ?>
  </fieldset>

  <fieldset class="panel">
    <legend>Inventory</legend>
    <p class="muted">For a potion or anything else that heals, fill in its healing dice, such as 2d4+2. <?= $c['is_creature'] ? 'It’s only a reminder, because creatures don’t bring items into campaigns.' : 'It then gets a button that heals someone and uses one up.' ?></p>
    <?php $repeater('items', 'item', $itemRow, ['name' => '', 'quantity' => 1, 'healing' => '', 'notes' => '']) ?>
  </fieldset>

  <fieldset class="panel">
    <legend>Details</legend>
    <?php foreach (LONG_FIELDS as $field => $label): ?>
    <label><?= $label ?><textarea name="<?= $field ?>" rows="6" maxlength="<?= MAX_TEXT ?>">
<?= e($c[$field]) ?></textarea></label>
    <?php endforeach ?>
  </fieldset>

  <div class="save-bar">
    <button class="primary"><?= $c['is_creature'] ? 'Save creature' : 'Save character' ?></button>
    <a class="button" href="<?= $c['is_creature'] ? 'creatures.php' : ($id === null ? 'index.php' : 'character.php?id=' . e($id)) ?>">Cancel</a>
    <?php if ($id !== null): ?><a class="delete-link" href="delete.php?id=<?= e($id) ?>">Delete <?= $c['is_creature'] ? 'creature' : 'character' ?></a><?php endif ?>
  </div>
  <input type="hidden" name="form_complete" value="1">
</form>

<datalist id="class-list"><?php foreach (CLASSES as $name => $_): ?><option value="<?= $name ?>"><?php endforeach ?></datalist>
<datalist id="species-list"><?php foreach (SPECIES as $name): ?><option value="<?= $name ?>"><?php endforeach ?></datalist>
<datalist id="alignment-list"><?php foreach (ALIGNMENTS as $name): ?><option value="<?= $name ?>"><?php endforeach ?></datalist>
<script type="application/json" id="rules"><?= json_encode(['classes' => CLASSES, 'slots' => $slotTables], JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?></script>
