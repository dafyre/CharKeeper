<?php
// The map with everyone's icons. An SVG keeps them in place at any size. map.js moves them.
$map = $campaign['map'];
$fogged = $map['fog'] && $page !== 'gm.php'; // GM mode sees through it
$picture = "map.php?id={$map['id']}" . ($fogged ? '&fog=' . fog_version($map) : ($map['fog'] ? '&gm=1' : ''));
[$columns, $rows] = fog_grid($map['width'], $map['height']);
$radius = max($map['width'], $map['height']) * $map['icon_size'] / 200;
$objects = array_filter($campaign['objects'], fn($o) => $page === 'gm.php' || !$o['hidden']);
$here = fn(array $piece): bool => $piece['map_id'] === $map['id'];
$placed = array_filter($fighters, $here);
// Draw whoever's turn it is last, so they end up on top.
uasort($placed, fn($a, $b) => ($a['key'] === $campaign['turn']) <=> ($b['key'] === $campaign['turn']));
// The player page follows the players' rules, even for someone who could also open GM mode.
$canMove = fn(array $f): bool => can_move(['gm_mode' => $page === 'gm.php'] + $campaign, $f);
$waiting = array_filter($fighters + $objects, fn($f) => $f['map_id'] === null && $canMove($f));
$elsewhere = $page === 'gm.php' ? array_filter($fighters, fn($f) => $f['map_id'] !== null && !$here($f)) : [];
// Stairs, doors and portals here that lead somewhere, and who could take them.
$ways = array_filter($objects, fn($o) => $here($o) && (other_end($campaign, $o)['map_id'] ?? null) !== null);
$travellers = array_filter($placed, $canMove);
// The maps to switch between. Players only have a choice when their characters are on different ones.
$tabs = $page === 'gm.php' || $campaign['is_gm'] ? $campaign['maps'] : array_intersect_key($campaign['maps'], array_flip($campaign['my_maps']));
?>
<section class="panel map-panel">
  <h2><?= e($map['name']) ?></h2>
  <?php if (count($tabs) > 1): ?>
  <nav class="map-tabs" aria-label="Maps">
    <?php foreach ($tabs as $tab): $party = array_filter($fighters, fn($f) => $f['is_character'] && $f['map_id'] === $tab['id']); ?>
    <a class="button" href="<?= $page ?>?id=<?= e($id) ?>&amp;map=<?= $tab['id'] ?>"<?= $tab['id'] === $map['id'] ? ' aria-current="true"' : '' ?>><?= e($tab['name']) ?><?php if ($party): ?> <small><?= e(implode(', ', array_column($party, 'name'))) ?></small><?php endif ?></a>
    <?php endforeach ?>
  </nav>
  <?php endif ?>
  <?php if ($page === 'gm.php'): ?>
  <?php $form('fog', 'inline-form fog-tools') ?>
    <input type="hidden" name="map" value="<?= $map['id'] ?>">
    <?php if (!$map['fog']): ?>
    <button name="do" value="fog_on">Turn on fog of war</button>
    <?php else: ?>
    <button type="button" class="toggle fog-brush" data-brush="uncover" aria-pressed="false">Uncover</button>
    <button type="button" class="toggle fog-brush" data-brush="cover" aria-pressed="false">Cover</button>
    <label>Brush<select name="brush" data-keep><?php foreach (FOG_BRUSHES as $size => $label): ?><option value="<?= $size ?>"<?= $size === DEFAULT_FOG_BRUSH ? ' selected' : '' ?>><?= $label ?></option><?php endforeach ?></select></label>
    <button name="do" value="fog_party">Uncover around the party</button>
    <button name="do" value="fog_clear">Uncover all</button>
    <button name="do" value="fog_cover">Cover all</button>
    <button name="do" value="fog_off">Turn off fog</button>
    <?php endif ?>
  </form>
  <?php endif ?>
  <svg id="map"<?= $map['height'] > $map['width'] ? ' class="tall"' : '' ?> viewBox="0 0 <?= $map['width'] ?> <?= $map['height'] ?>" data-map="<?= $map['id'] ?>" data-units="<?= MAP_UNITS ?>" role="group" aria-label="Map">
    <defs><clipPath id="icon-shape"><circle r="<?= $radius ?>"/></clipPath></defs>
    <image id="map-image" href="<?= e($picture) ?>" width="<?= $map['width'] ?>" height="<?= $map['height'] ?>"<?= $fogged ? ' preserveAspectRatio="none"' : '' ?>/>
    <?php if ($map['fog'] && !$fogged): ?><path id="fog" d="<?= fog_path($map) ?>" transform="scale(<?= $map['width'] / $columns ?> <?= $map['height'] / $rows ?>)" data-columns="<?= $columns ?>" data-rows="<?= $rows ?>" data-cells="<?= fog_cells($map) ?>"/><?php endif ?>
    <?php foreach ($objects as $o): // under the icons of whoever stands there
        if (!$here($o)) continue;
        $movable = $canMove($o);
        ?>
    <g class="icon object<?= $movable ? ' movable' : '' ?><?= $o['hidden_by_gm'] || $o['fogged'] ? ' hidden-icon' : '' ?>" transform="translate(<?= round($o['map_x'] / MAP_UNITS * $map['width'], 1) ?> <?= round($o['map_y'] / MAP_UNITS * $map['height'], 1) ?>)" data-who="<?= $o['key'] ?>"<?= $movable ? ' tabindex="0" role="button" aria-label="' . e($o['name']) . ', move with the arrow keys"' : '' ?>>
      <image href="<?= object_picture($o) ?>" x="<?= -.85 * $radius ?>" y="<?= -.85 * $radius ?>" width="<?= 1.7 * $radius ?>" height="<?= 1.7 * $radius ?>"/>
      <circle class="icon-ring" r="<?= $radius ?>" stroke-width="<?= round($radius / 7, 1) ?>"/>
      <text class="icon-name" y="<?= round($radius * 1.45, 1) ?>" font-size="<?= round($radius * .5, 1) ?>" stroke-width="<?= round($radius / 6, 1) ?>"><?= e($o['name']) ?></text>
    </g>
    <?php endforeach ?>
    <?php foreach ($placed as $f):
        $movable = $canMove($f);
        $x = $f['map_x'] / MAP_UNITS * $map['width'];
        $y = $f['map_y'] / MAP_UNITS * $map['height'];
        $url = campaign_portrait_url($f, $id);
        $class = 'icon' . ($movable ? ' movable' : '') . ($f['key'] === $campaign['turn'] ? ' active' : '') . ($f['is_character'] ? '' : ' creature') . ($url === null ? '' : ' pictured')
            . ($f['hidden_by_gm'] || $f['fogged'] ? ' hidden-icon' : '') . ($f['current_hp'] === 0 ? ' down' : '');
        ?>
    <g class="<?= $class ?>" transform="translate(<?= round($x, 1) ?> <?= round($y, 1) ?>)" data-who="<?= $f['key'] ?>"<?= $movable ? ' tabindex="0" role="button" aria-label="' . e($f['name']) . ', move with the arrow keys"' : '' ?>>
      <circle class="icon-back" r="<?= $radius ?>"/>
      <?php if ($url !== null): ?><image href="<?= e($url) ?>" x="<?= -$radius ?>" y="<?= -$radius ?>" width="<?= 2 * $radius ?>" height="<?= 2 * $radius ?>" clip-path="url(#icon-shape)"/>
      <?php else: ?><text class="icon-letter" font-size="<?= $radius ?>" dy=".35em"><?= e(mb_strtoupper(mb_substr($f['name'], 0, 1)) . (preg_match('/ (\d+)$/D', $f['name'], $number) ? $number[1] : '')) ?></text><?php endif ?>
      <circle class="icon-ring" r="<?= $radius ?>" stroke-width="<?= round($radius / 7, 1) ?>"/>
      <text class="icon-name" y="<?= round($radius * 1.6, 1) ?>" font-size="<?= round($radius * .55, 1) ?>" stroke-width="<?= round($radius / 6, 1) ?>"><?= e($f['name']) ?></text>
    </g>
    <?php endforeach ?>
  </svg>
  <?php $form('move') ?><input type="hidden" name="map" value="<?= $map['id'] ?>"></form>
  <?php if ($waiting): ?>
  <p class="map-tray" id="map-tray"><span class="muted">Not on the map:</span>
    <?php foreach ($waiting as $f): ?><button type="button" class="place toggle" data-who="<?= $f['key'] ?>" aria-pressed="false">Place <?= e($f['name']) ?></button>
    <?php endforeach ?></p>
  <?php endif ?>
  <?php if ($elsewhere): ?>
  <details class="map-elsewhere" data-key="elsewhere">
    <summary>Bring someone from another map</summary>
    <p class="map-tray"><?php foreach ($elsewhere as $f): ?><button type="button" class="place toggle" data-who="<?= $f['key'] ?>" aria-pressed="false">Place <?= e($f['name']) ?></button>
    <?php endforeach ?></p>
  </details>
  <?php endif ?>
  <?php if ($ways && $travellers): $form('travel', 'inline-form travel') ?>
    <input type="hidden" name="do" value="travel">
    <?php if (count($travellers) === 1): ?><input type="hidden" name="who" value="<?= array_key_first($travellers) ?>">
    <?php else: ?><label>Who goes<select name="who" data-keep>
      <?php if ($page === 'gm.php' && count(array_filter($travellers, fn($f) => $f['is_character'])) > 1): ?><option value="all">All characters here</option><?php endif ?>
      <?php foreach ($travellers as $key => $f): ?><option value="<?= $key ?>"><?= e($f['name']) ?></option><?php endforeach ?>
    </select></label><?php endif ?>
    <?php foreach ($ways as $key => $o): $shut = is_shut($o) && $page !== 'gm.php'; ?>
    <button name="through" value="<?= $key ?>"<?= $shut ? ' disabled' : '' ?>>Go through <?= e($o['name']) ?><?= $page === 'gm.php' ? ' to ' . e($campaign['maps'][other_end($campaign, $o)['map_id']]['name']) : ($shut ? ' (closed)' : '') ?></button>
    <?php endforeach ?>
  </form><?php endif ?>
  <p class="muted roll-hint"><?= $page === 'gm.php'
      ? 'Drag any icon to move it.' . ($campaign['round'] ? ' Players can move their own on their turn.' : '') . ($map['fog'] ? ' Shaded parts are in the fog. Players can’t see them, or anything standing there but their own characters.' : '')
      : ($campaign['round'] ? ($myTurn ? 'It’s your turn: drag your icon to move it.' : 'You can move your icon on your turn.') : 'Drag your icon to move it. During a fight, you can only move on your turn.') ?></p>
</section>
