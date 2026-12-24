<?php
// Everything in GM mode except the map upload. live.js keeps it up to date.
require __DIR__ . '/campaign_form.php';
$creatureFields = function (array $f) { ?>
    <label class="wide">Name<input name="name" maxlength="70" required value="<?= e($f['name'] ?? '') ?>"></label>
    <label>Armor class<input type="number" name="armor_class" min="0" max="99" required value="<?= e($f['armor_class'] ?? 10) ?>"></label>
    <label>Initiative bonus<input type="number" name="initiative_bonus" min="-20" max="20" value="<?= e($f['initiative_bonus'] ?? 0) ?>"></label>
    <label>Save bonus<input type="number" name="save_bonus" min="-20" max="20" value="<?= e($f['save_bonus'] ?? 0) ?>"></label>
<?php };
$fighting = array_map(fn($key) => $fighters[$key], $order);
$idle = array_filter($fighters, fn($f) => $campaign['round'] === 0 || $f['initiative'] === null);
$groups = [
    'In the fight' => $campaign['round'] ? $fighting : [],
    'Characters'   => array_filter($idle, fn($f) => $f['is_character']),
    'Creatures'    => array_filter($idle, fn($f) => !$f['is_character']),
];
?>
<div class="title-row">
  <div>
    <h1><?= e($campaign['name']) ?></h1>
    <p class="subtitle">GM mode</p>
  </div>
  <a class="button" href="campaign.php?id=<?= e($id) ?>">Player view</a>
</div>

<section class="panel turn-bar">
<?php if ($campaign['round']): ?>
  <h2>Round <?= e($campaign['round']) ?>: <?= e($current['name'] ?? 'nobody') ?>’s turn</h2>
  <?php $form('turn', 'actions') ?>
    <input type="hidden" name="turn" value="<?= e($campaign['turn']) ?>">
    <input type="hidden" name="round" value="<?= e($campaign['round']) ?>">
    <button name="do" value="next" class="primary">Next turn</button>
    <button name="do" value="back">Back</button>
  </form>
  <?php require __DIR__ . '/gm_end_fight.php' ?>
<?php else: ?>
  <details data-key="start">
    <summary>Start a fight</summary>
    <?php $form('start') ?>
      <p class="muted">Tick who is in it. Type the initiative totals your players rolled, and CharKeeper rolls the rest.</p>
      <ul class="lines starters">
      <?php foreach ($fighters as $key => $f): ?>
        <li>
          <label class="check"><input type="checkbox" name="join[<?= $key ?>]"<?= ($f['is_character'] && $f['is_gm']) || ($f['map_id'] !== null && $f['map_id'] !== $campaign['map']['id']) ? '' : ' checked' ?>> <?= e($f['name']) ?> <span class="muted">(<?= signed($f['bonus']) ?>)</span></label>
          <input type="number" name="initiative[<?= $key ?>]" min="-20" max="60" placeholder="Roll" aria-label="Initiative total for <?= e($f['name']) ?>">
        </li>
      <?php endforeach ?>
      </ul>
      <button name="do" value="start_fight" class="primary">Start fight</button>
    </form>
  </details>
<?php endif ?>
</section>

<?php if ($campaign['round'] && $current !== null && can_act($current)): ?>
<section class="panel">
  <?php if (!$current['is_character']): ?>
  <h2>Attack or cast a spell with <?= e($current['name']) ?></h2>
  <?php require __DIR__ . '/campaign_act.php' ?>
  <?php else: ?>
  <details data-key="act-for">
    <summary>Attack, cast a spell or use an item for <?= e($current['name']) ?></summary>
    <?php require __DIR__ . '/campaign_act.php' ?>
  </details>
  <?php endif ?>
</section>
<?php endif ?>

<?php // The map takes most of the width of the screen, above the lists and the log. ?>
<?php if ($campaign['map']): require __DIR__ . '/campaign_map.php'; ?>
<div class="map-tools">
  <?php $form('icon-size', 'inline-form') ?>
    <input type="hidden" name="map" value="<?= $campaign['map']['id'] ?>">
    <label>Token size on this map<select name="size"><?php foreach (TOKEN_SIZES as $size => $label): ?><option value="<?= $size ?>"<?= $size === $campaign['map']['icon_size'] ? ' selected' : '' ?>><?= $label ?></option><?php endforeach ?></select></label>
    <button name="do" value="icon_size">Change</button>
  </form>
  <?php $form('map-name', 'inline-form map-name') ?>
    <input type="hidden" name="map" value="<?= $campaign['map']['id'] ?>">
    <label>Map name (players see it)<input name="name" maxlength="60" required value="<?= e($campaign['map']['name']) ?>"></label>
    <button name="do" value="map_name">Rename</button>
  </form>
  <details data-key="map-remove"><summary>Remove this map</summary><?php $form('map-remove') ?><input type="hidden" name="map" value="<?= $campaign['map']['id'] ?>"><button name="do" value="map_remove" class="danger">Remove <?= e($campaign['map']['name']) ?></button></form></details>
</div>
<?php endif ?>
<div class="table-top">
<div class="column">
<?php if (!$campaign['map']): ?>
<p class="muted">No map yet. <a href="#map-form">Add a map</a> for everyone to place their icons on.</p>
<?php endif ?>

<?php foreach ($groups as $title => $group): if (!$group) continue; ?>
<section class="panel">
  <h2><?= $title ?></h2>
  <ul class="gm-list">
  <?php foreach ($group as $f) require __DIR__ . '/gm_fighter.php' ?>
  </ul>
</section>
<?php endforeach ?>

<?php require __DIR__ . '/gm_objects.php' ?>

<section class="panel">
  <h2>Add creatures</h2>
  <?php if ($creatures): $form('creature-use', 'fight-form') ?>
    <label class="wide">Creature<select name="creature"><?php foreach ($creatures as $option): ?><option value="<?= e($option['id']) ?>"><?= e($option['name']) ?> (AC <?= e($option['armor_class']) ?>, <?= e($option['max_hp']) ?> HP)</option><?php endforeach ?></select></label>
    <label>How many<input type="number" name="count" min="1" max="20" value="1"></label>
    <label>Hit points<input name="hp" maxlength="30" placeholder="As on the sheet"></label>
    <label class="check"><input type="checkbox" name="hidden"> Hide from players</label>
    <button name="do" value="creature_use" class="primary">Add</button>
  </form>
  <?php else: ?>
  <p>Make creatures with attacks, spells and a picture, then add them to any campaign you run.</p>
  <?php endif ?>
  <p class="roll-hint"><a href="edit.php?creature=1" target="_blank">New creature<span class="sr"> (opens in a new tab)</span></a> · <a href="creatures.php" target="_blank">Your creatures<span class="sr"> (opens in a new tab)</span></a></p>
  <details data-key="quick"><summary>Quick creature without a sheet</summary>
  <?php $form('creature-add', 'fight-form') ?>
    <?php $creatureFields([]) ?>
    <label>Hit points<input name="hp" maxlength="30" placeholder="7 or 2d6" required></label>
    <label>How many<input type="number" name="count" min="1" max="20" value="1"></label>
    <label class="wide">Notes<input name="notes" maxlength="500" placeholder="Attacks, tactics, loot"></label>
    <label class="check"><input type="checkbox" name="hidden"> Hide from players</label>
    <button name="do" value="creature_add">Add</button>
  </form></details>
</section>
</div>

<div class="column">
<?php require __DIR__ . '/campaign_log.php' ?>
<?php foreach ([
    'scene'    => ['The scene', 'Players see this on the campaign page.', 'Show players'],
    'gm_notes' => ['GM notes', 'Only visible in GM mode.', 'Save notes'],
] as $field => [$label, $hint, $button]): ?>
<section class="panel">
  <h2><?= $label ?></h2>
  <?php $form($field) ?>
    <input type="hidden" name="base" value="<?= md5($campaign[$field]) ?>">
    <label><?= $hint ?><textarea name="<?= $field ?>" rows="6" maxlength="<?= MAX_TEXT ?>">
<?= e($campaign[$field]) ?></textarea></label>
    <button name="do" value="<?= $field ?>"><?= $button ?></button>
  </form>
</section>
<?php endforeach ?>

<section class="panel">
  <h2>Players</h2>
  <ul class="lines players">
  <?php foreach ($campaign['members'] as $member): $memberIsGm = in_array($member['user_id'], $campaign['gm_ids'], true); ?>
    <li>
      <b><?= e($member['username']) ?></b>
      <span class="tag"><?= $memberIsGm ? 'GM' : ($member['gm_mode'] ? 'Can open GM mode' : 'Player') ?></span>
      <?php if (!$member['joined']): ?><span class="muted">Invited</span><?php endif ?>
      <?php if ($campaign['is_gm'] && !$memberIsGm): $form("member-{$member['user_id']}", 'actions') ?>
        <input type="hidden" name="member" value="<?= e($member['user_id']) ?>">
        <button name="do" value="<?= $member['gm_mode'] ? 'disallow' : 'allow' ?>"><?= $member['gm_mode'] ? 'Close GM mode' : 'Let them open GM mode' ?></button>
      </form><?php endif ?>
      <?php if ($campaign['is_gm'] && $member['user_id'] !== $userId): ?>
      <details data-key="remove-<?= e($member['user_id']) ?>"><summary>Remove</summary><?php $form("remove-{$member['user_id']}") ?>
        <input type="hidden" name="member" value="<?= e($member['user_id']) ?>">
        <p>Their characters go back to them, with everything they’ve gained.</p>
        <button name="do" value="remove_player" class="danger">Remove <?= e($member['username']) ?></button>
      </form></details>
      <?php endif ?>
    </li>
  <?php endforeach ?>
  </ul>
  <?php if ($campaign['is_gm']): ?>
  <h3>Invite a player</h3>
  <?php $form('invite', 'stack') ?>
    <label>Their username<input name="username" maxlength="32" autocapitalize="none" required></label>
    <label class="check"><input type="checkbox" name="gm_mode"> They can open GM mode</label>
    <div><button name="do" value="invite">Invite</button></div>
  </form>
  <p class="muted">Players need a CharKeeper account. The site’s admin can create sign-up links on the Encounters page.</p>
  <?php else: ?>
  <p class="muted">Only a GM can invite players or change who opens GM mode.</p>
  <?php endif ?>
</section>

<?php if ($campaign['is_gm']): ?>
<section class="panel">
  <details data-key="details"><summary>Name and description</summary>
  <?php $form('details', 'stack') ?>
    <label>Name<input name="name" maxlength="80" required value="<?= e($campaign['name']) ?>"></label>
    <label>What it’s about<textarea name="description" rows="3" maxlength="500">
<?= e($campaign['description']) ?></textarea></label>
    <div><button name="do" value="details">Save details</button></div>
  </form></details>
  <details data-key="delete"><summary>Delete this campaign</summary>
  <?php $form('delete', '', false) ?>
    <p>This removes the maps, notes, creatures and log for everyone. It can’t be undone. Characters go back to their players.</p>
    <button name="do" value="delete" class="danger">Delete campaign</button>
  </form></details>
</section>
<?php endif ?>
</div>
</div>
