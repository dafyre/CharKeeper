<?php
// One character or creature, $f, in GM mode.
$key = $f['key'];
$who = '<input type="hidden" name="who" value="' . $key . '">';
?>
<li<?= $key === $campaign['turn'] ? ' class="now"' : '' ?>>
  <div class="gm-line">
    <?php if ($campaign['round'] && $f['initiative'] !== null): ?><span class="initiative"><span class="sr">Initiative </span><?= e($f['initiative']) ?></span><?php endif ?>
    <?php if (($picture = campaign_portrait_url($f, $id)) !== null) echo portrait_img($picture, $f['name']) ?>
    <div class="gm-name">
      <b><?= e($f['name']) ?></b>
      <?php if ($f['is_character']): ?><span class="muted"><?= e($f['username']) ?></span><?php if ($f['is_gm']): ?> <span class="tag">GM</span><?php endif ?><?php elseif ($f['hidden']): ?><span class="tag"><?= hidden_word($f) ?></span><?php endif ?>
      <?php if ($f['map_id'] !== null && $f['map_id'] !== $campaign['map']['id']): ?><a href="gm.php?id=<?= e($id) ?>&amp;map=<?= $f['map_id'] ?>"><?= e($campaign['maps'][$f['map_id']]['name']) ?></a><?php endif ?>
      <span class="muted">AC <b><?= e($f['armor_class']) ?></b></span>
    </div>
    <div class="gm-hp"><b><?= e($f['current_hp']) ?></b> / <?= e($f['max_hp']) ?><?= $f['temp_hp'] ? ' + ' . e($f['temp_hp']) : '' ?> HP
      <progress class="hp" max="<?= e($f['max_hp']) ?>" value="<?= e($f['current_hp']) ?>" aria-hidden="true"></progress></div>
    <?php $form("hp-$key", 'gm-hp-form') ?>
      <?= $who ?>
      <input name="amount" maxlength="30" placeholder="7 or 2d6" aria-label="Hit points for <?= e($f['name']) ?>" required>
      <button name="do" value="damage">Damage</button>
      <button name="do" value="heal">Heal</button>
      <button name="do" value="temp">Temp</button>
    </form>
  </div>
  <details data-key="more-<?= $key ?>">
    <summary>More<span class="sr"> about <?= e($f['name']) ?></span></summary>
    <?php $s = $f['is_character'] ? $f : fighter_sheet($f); if ($s !== null): $stats = derived_stats($s); ?>
    <p><?= e(trim($f['is_character'] ? "Level {$s['level']} {$s['species']} {$s['class']}" : "Challenge {$s['level']} {$s['species']}")) ?> · Speed <?= e($s['speed']) ?> ft · Passive Perception <b><?= e($stats['passive_perception']) ?></b><?= $s['spell_ability'] ? ' · Spell save DC <b>' . e($stats['spell_dc']) . '</b>' : '' ?></p>
    <p>Saves: <?= implode(', ', array_map(fn($a) => ABILITIES[$a] . ' <b>' . signed($stats['saves'][$a]) . '</b>', array_keys(ABILITIES))) ?></p>
    <?php if ($s['skills']): ?><p>Skills: <?= implode(', ', array_map(fn($s) => SKILLS[$s][0] . ' <b>' . signed($stats['skills'][$s]) . '</b>', array_intersect(array_keys(SKILLS), array_keys($s['skills'])))) ?></p><?php endif ?>
    <?php endif ?>
    <?php if ($f['is_character'] && $f['current_hp'] === 0): ?><p>Death saves: <?= e($f['death_successes']) ?> successes, <?= e($f['death_failures']) ?> failures</p><?php endif ?>
    <?php if (!$f['is_character']): ?>
    <?php if ($s !== null): ?>
    <?php if ($own = own_attacks($s)): ?><p>Attacks: <?= implode(', ', array_map(function ($attack) use ($stats) { [$hit, $damage] = attack_line($attack, $stats); return e($attack['name']) . " <b>$hit</b>" . ($damage === '' ? '' : ' (' . e($damage) . ')') . ($attack['notes'] === '' ? '' : ' ' . e($attack['notes'])); }, $own)) ?></p><?php endif ?>
    <?php if ($spells = other_spells($s)): ?><p>Other spells: <?= e(implode(', ', array_column($spells, 'name'))) ?></p><?php endif ?>
    <?php if ($s['slots']): ?><p>Slots left: <?= implode(', ', array_map(fn($level, $slot) => "level $level <b>" . ($slot['total'] - $slot['used']) . '</b>', array_keys($s['slots']), $s['slots'])) ?></p><?php endif ?>
    <?php foreach (['features', 'proficiencies', 'notes'] as $field): if ($s[$field] !== ''): ?><p class="prose"><?= e($s[$field]) ?></p><?php endif; endforeach ?>
    <?php endif ?>
    <?php if ($f['notes'] !== ''): ?><p class="prose"><?= e($f['notes']) ?></p><?php endif ?>
    <?php $form("edit-$key", 'fight-form') ?>
      <?= $who ?>
      <?php $creatureFields($f) ?>
      <label>Maximum HP<input type="number" name="max_hp" min="1" max="9999" required value="<?= e($f['max_hp']) ?>"></label>
      <label class="wide">Notes<input name="notes" maxlength="500" value="<?= e($f['notes']) ?>"></label>
      <button name="do" value="creature_save">Save</button>
    </form>
    <?php endif ?>
    <?php if ($campaign['round']): $form("init-$key", 'inline-form') ?>
      <?= $who ?>
      <label>Initiative<input type="number" name="initiative" min="-20" max="60" placeholder="Roll" value="<?= e($f['initiative']) ?>"></label>
      <button name="do" value="initiative"><?= $f['initiative'] === null ? 'Join the fight' : 'Change' ?></button>
      <?php if ($f['initiative'] !== null): ?><button name="do" value="sit_out">Take out of the fight</button><?php endif ?>
    </form><?php endif ?>
    <?php $form("manage-$key", 'gm-manage') ?>
      <?= $who ?>
      <?php if ($f['map_x'] !== null): ?><button name="do" value="off_map">Take off the map</button><?php endif ?>
      <?php if (!$f['is_character']): ?>
      <button name="do" value="<?= $f['hidden_by_gm'] ? 'creature_show' : 'creature_hide' ?>"><?= $f['hidden_by_gm'] ? 'Show to players' : 'Hide from players' ?></button>
      <button name="do" value="creature_rest">Restore HP<?= $f['sheet'] === null ? '' : ' and slots' ?></button>
      <button name="do" value="creature_remove">Remove</button>
      <?php elseif ($campaign['is_gm']): ?>
      <input type="hidden" name="character" value="<?= e($f['id']) ?>">
      <button name="do" value="<?= $f['is_gm'] ? 'stop_gm' : 'make_gm' ?>"><?= $f['is_gm'] ? 'Stop being a GM' : 'Make a GM' ?></button>
      <?php endif ?>
    </form>
  </details>
</li>
