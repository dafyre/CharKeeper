<?php
// The map with everyone's icons. An SVG keeps them in place at any size. map.js moves them.
$map = $campaign['map'];
$radius = max($map['width'], $map['height']) * $map['icon_size'] / 200;
$placed = array_filter($fighters, fn($f) => $f['map_x'] !== null);
// Draw whoever's turn it is last, so they end up on top.
uasort($placed, fn($a, $b) => ($a['key'] === $campaign['turn']) <=> ($b['key'] === $campaign['turn']));
// The player page follows the players' rules, even for someone who could also open GM mode.
$canMove = fn(array $f): bool => can_move(['gm_mode' => $page === 'gm.php'] + $campaign, $f);
$waiting = array_filter($fighters, fn($f) => $f['map_x'] === null && $canMove($f));
?>
<section class="panel map-panel">
  <h2>Map</h2>
  <svg id="map"<?= $map['height'] > $map['width'] ? ' class="tall"' : '' ?> viewBox="0 0 <?= $map['width'] ?> <?= $map['height'] ?>" data-map="<?= $map['id'] ?>" data-units="<?= MAP_UNITS ?>" role="group" aria-label="Map">
    <defs><clipPath id="icon-shape"><circle r="<?= $radius ?>"/></clipPath></defs>
    <image id="map-image" href="map.php?id=<?= $map['id'] ?>" width="<?= $map['width'] ?>" height="<?= $map['height'] ?>"/>
    <?php foreach ($placed as $f):
        $movable = $canMove($f);
        $x = $f['map_x'] / MAP_UNITS * $map['width'];
        $y = $f['map_y'] / MAP_UNITS * $map['height'];
        $url = campaign_portrait_url($f, $id);
        $class = 'icon' . ($movable ? ' movable' : '') . ($f['key'] === $campaign['turn'] ? ' active' : '') . ($f['is_character'] ? '' : ' creature') . ($url === null ? '' : ' pictured')
            . ($f['hidden'] ? ' hidden-icon' : '') . ($f['current_hp'] === 0 ? ' down' : '');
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
  <p class="muted roll-hint"><?= $page === 'gm.php'
      ? 'Drag any icon to move it.' . ($campaign['round'] ? ' Players can move their own on their turn.' : '')
      : ($campaign['round'] ? ($myTurn ? 'It’s your turn: drag your icon to move it.' : 'You can move your icon on your turn.') : 'Drag your icon to move it. During a fight, you can only move on your turn.') ?></p>
</section>
