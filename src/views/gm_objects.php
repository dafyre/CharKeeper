<?php
// Chests, doors and other things on the map, for GM mode.
$receivers = array_filter($fighters, fn($f) => $f['is_character']);

/** Where stairs, a door or a portal can lead: a new one on any map, or one that isn't connected yet. */
$whereTo = function (?array $o) use ($campaign): void {
    foreach ($campaign['maps'] as $map) { ?><option value="map:<?= $map['id'] ?>"><?= e($map['name']) ?></option><?php }
    if ($o === null) return;
    foreach ($campaign['objects'] as $key => $end) {
        if ($end['id'] === $o['id'] || !OBJECT_KINDS[$end['kind']]['links'] || other_end($campaign, $end)) continue; ?>
        <option value="<?= $key ?>"><?= e($end['name'] . ($end['map_id'] === null ? ' (not on a map)' : ' on ' . $campaign['maps'][$end['map_id']]['name'])) ?></option>
    <?php }
};

/** Fields for what an object is and what's inside. $key keeps an open "More items" open. */
$objectFields = function (?array $o, string $key): void {
    $contents = $o['contents'] ?? ['coins' => [], 'items' => []];
    $row = function (int $i) use ($contents): void {
        $item = $contents['items'][$i] ?? ['name' => '', 'quantity' => 1, 'notes' => '']; ?>
      <div class="reward">
        <label>Item<input name="items[<?= $i ?>][name]" maxlength="80" value="<?= e($item['name']) ?>"></label>
        <label>Quantity<input type="number" name="items[<?= $i ?>][quantity]" min="1" max="65535" value="<?= e($item['quantity']) ?>"></label>
        <label>Healing dice<input name="items[<?= $i ?>][healing]" maxlength="30" placeholder="If it heals" value="<?= e($item['healing'] ?? '') ?>"></label>
        <label>Item notes<input name="items[<?= $i ?>][notes]" maxlength="255" value="<?= e($item['notes']) ?>"></label>
      </div>
    <?php };
    $shown = min(REWARD_ITEMS, count($contents['items']) + 1); ?>
      <div class="reward">
        <label>What it is<select name="kind"><?php foreach (OBJECT_KINDS as $kind => $about): ?><option value="<?= $kind ?>"<?= $kind === ($o['kind'] ?? 'chest') ? ' selected' : '' ?>><?= $about['label'] ?></option><?php endforeach ?></select></label>
        <label>Name (players see it)<input name="name" maxlength="70" value="<?= e($o['name'] ?? '') ?>" placeholder="Same as what it is"></label>
      </div>
      <label>Notes for GM mode<input name="notes" maxlength="500" value="<?= e($o['notes'] ?? '') ?>" placeholder="Locked, DC 15"></label>
      <h3>What’s inside</h3>
      <div class="reward">
        <?php foreach (COINS as $coin => $label): ?>
        <label><?= $label ?><input type="number" name="<?= $coin ?>" min="0" max="<?= MAX_COINS ?>" placeholder="0" value="<?= e($contents['coins'][$coin] ?? '') ?>"></label>
        <?php endforeach ?>
      </div>
      <?php for ($i = 0; $i < $shown; $i++) $row($i) ?>
      <?php if ($shown < REWARD_ITEMS): ?>
      <details data-key="<?= $key ?>-items">
        <summary>More items</summary>
        <?php for (; $i < REWARD_ITEMS; $i++) $row($i) ?>
      </details>
      <?php endif ?>
<?php };
?>
<section class="panel" id="objects">
  <h2>Chests and other objects</h2>
  <?php if ($campaign['objects']): ?>
  <ul class="lines">
  <?php foreach ($campaign['objects'] as $key => $o):
      $inside = contents_words($o['contents']);
      $who = '<input type="hidden" name="who" value="' . $key . '"><input type="hidden" name="base" value="' . md5(to_json($o['contents'])) . '">'; ?>
    <li>
      <div class="object-line">
        <img src="<?= object_picture($o) ?>" alt="" width="44" height="44">
        <div>
          <b><?= e($o['name']) ?></b>
          <?php if ($o['opened'] && OBJECT_KINDS[$o['kind']]['opens']): ?><span class="tag">Open</span><?php endif ?>
          <?php if ($o['hidden']): ?><span class="tag"><?= hidden_word($o) ?></span><?php endif ?>
          <?php if ($o['map_x'] === null): ?><span class="tag">Not on the map</span><?php elseif ($o['map_id'] !== $campaign['map']['id']): ?><a href="gm.php?id=<?= e($id) ?>&amp;map=<?= $o['map_id'] ?>"><?= e($campaign['maps'][$o['map_id']]['name']) ?></a><?php endif ?>
          <?php if ($end = other_end($campaign, $o)): ?><p>Leads to <?= $end['map_id'] === null ? e($end['name']) . ', which isn’t on a map yet' : '<a href="gm.php?id=' . e($id) . '&amp;map=' . $end['map_id'] . '">' . e($campaign['maps'][$end['map_id']]['name']) . '</a>' ?></p><?php endif ?>
          <?php if ($inside): ?><p>Inside: <?= e(implode(', ', $inside)) ?></p><?php endif ?>
          <?php if ($o['notes'] !== ''): ?><p class="muted"><?= e($o['notes']) ?></p><?php endif ?>
        </div>
      </div>
      <?php if ($inside && $receivers): ?>
      <details data-key="give-<?= $key ?>">
        <summary>Give what’s inside</summary>
        <?php $form("give-$key") ?>
          <?= $who ?>
          <div class="survivors">
            <?php foreach ($inside as $what => $words): ?>
            <label class="check"><input type="checkbox" name="give[<?= e($what) ?>]" checked> <?= e($words) ?></label>
            <?php endforeach ?>
          </div>
          <div class="inline-form">
            <label>Goes to<select name="for">
              <?php if (count($receivers) > 1): ?><option value="">Choose</option><?php endif ?>
              <?php foreach ($receivers as $r => $f): ?><option value="<?= $r ?>"><?= e($f['name']) ?></option><?php endforeach ?>
              <?php if (count(array_filter($receivers, fn($f) => !$f['is_gm'])) > 1): ?><option value="all">Split coins between all players</option><?php endif ?>
            </select></label>
            <button name="do" value="object_give" class="primary">Give</button>
          </div>
        </form>
      </details>
      <?php endif ?>
      <?php if (OBJECT_KINDS[$o['kind']]['links'] && !$end && $campaign['maps']): $form("connect-$key", 'inline-form') ?>
        <?= $who ?>
        <label>Leads to<select name="to"><option value="">Choose</option><?php $whereTo($o) ?></select></label>
        <button name="do" value="object_connect">Connect</button>
      </form><?php endif ?>
      <details data-key="more-<?= $key ?>">
        <summary>More<span class="sr"> about <?= e($o['name']) ?></span></summary>
        <?php $form("save-$key", 'object-form') ?>
          <?= $who ?>
          <?php $objectFields($o, $key) ?>
          <button name="do" value="object_save">Save</button>
        </form>
        <?php $form("manage-$key", 'gm-manage') ?>
          <?= $who ?>
          <?php if (OBJECT_KINDS[$o['kind']]['opens']): ?><button name="do" value="<?= $o['opened'] ? 'object_close' : 'object_open' ?>"><?= $o['opened'] ? 'Close it' : 'Open it' ?></button><?php endif ?>
          <button name="do" value="<?= $o['hidden_by_gm'] ? 'object_show' : 'object_hide' ?>"><?= $o['hidden_by_gm'] ? 'Show to players' : 'Hide from players' ?></button>
          <?php if ($o['map_x'] !== null): ?><button name="do" value="off_map">Take off the map</button><?php endif ?>
          <?php if ($end): ?><button name="do" value="object_disconnect">Disconnect</button><?php endif ?>
          <button name="do" value="object_remove">Remove</button>
        </form>
      </details>
    </li>
  <?php endforeach ?>
  </ul>
  <?php endif ?>
  <details data-key="object-add">
    <summary>Add a chest, door, stairs, portal or other object</summary>
    <?php $form('object-add', 'object-form') ?>
      <?php $objectFields(null, 'object-add') ?>
      <?php if (count($campaign['maps']) > 1): ?><label>Leads to (stairs, doors and portals)<select name="to"><option value="">Nowhere</option><?php $whereTo(null) ?></select></label><?php endif ?>
      <label class="check"><input type="checkbox" name="hidden"> Hide from players</label>
      <button name="do" value="object_add" class="primary">Add</button>
    </form>
  </details>
</section>
