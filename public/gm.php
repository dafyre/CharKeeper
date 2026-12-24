<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

// GM mode: runs a campaign, in a tab of its own beside the player's own character.
$user = require_login();
$userId = (int) $user['id'];
$id = (int) input('id', $_GET);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_campaign_form($userId, $id, 'gm.php');
}
$campaign = find_campaign($userId, $id) ?? campaign_missing();
if (!$campaign['gm_mode']) {
    fail(403, 'GM mode is closed to you', 'Ask a GM of this campaign to let you open GM mode.');
}
$page = 'gm.php';
$campaign['map'] = $campaign['maps'][(int) input('map', $_GET)] ?? null;
if ($campaign['map'] === null && $campaign['maps']) {
    if (count($campaign['maps']) > 1 && !wants_json()) {
        redirect("gm.php?id=$id&map={$campaign['home_map']}"); // so it doesn't change when the party moves on
    }
    $campaign['map'] = $campaign['maps'][$campaign['home_map']];
}
$fighters = $campaign['fighters'];
$order = fight_order($fighters);
$current = $fighters[$campaign['turn']] ?? null;
$creatures = list_creatures($userId);
$views = dirname(__DIR__) . '/src/views';

ob_start();
require "$views/gm.php";
$live = live_region(ob_get_clean(), "GM: {$campaign['name']}");

page_top("GM: {$campaign['name']}", $user, ['times.js', 'live.js', 'healing.js', 'map.js']);
?>
<p id="live-status" class="play-status" role="status"></p>
<?= $live ?>
<?php // Outside the live part, which would lose the chosen file. ?>
<section class="panel">
  <h2>Add a map</h2>
  <form class="map-upload" id="map-form" method="post" action="gm.php?id=<?= e($id) ?>" enctype="multipart/form-data" data-key="map-upload">
    <?= csrf_field() ?>
    <label>Name (players see it)<input name="name" maxlength="60" placeholder="The cellar"></label>
    <label>Picture (JPEG, PNG or WebP)<input type="file" name="picture" accept="image/jpeg,image/png,image/webp" required data-max-bytes="<?= MAX_MAP_BYTES ?>" data-max-side="<?= MAX_MAP_SIDE ?>"></label>
    <label class="token-size">Token size<select name="size"><?php foreach (TOKEN_SIZES as $size => $label): ?><option value="<?= $size ?>"<?= $size === DEFAULT_TOKEN_SIZE ? ' selected' : '' ?>><?= $label ?></option><?php endforeach ?></select></label>
    <label class="check"><input type="checkbox" name="fog"> Start covered in fog</label>
    <button name="do" value="map">Upload map</button>
  </form>
  <p class="muted roll-hint">A campaign can have several maps. Connect them with stairs, doors or portals, and players see the map their character is on. Anyone in GM mode can add one.</p>
</section>
<?php
page_bottom();
