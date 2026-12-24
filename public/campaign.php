<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

// A campaign as its players see it. gm.php is where it's run.
$user = require_login();
$userId = (int) $user['id'];
$id = (int) input('id', $_GET);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_campaign_form($userId, $id, 'campaign.php');
}
$campaign = find_campaign($userId, $id) ?? campaign_missing();
if (!$campaign['joined']) {
    redirect('campaigns.php'); // the invitation is there
}
$page = 'campaign.php';
$campaign['map'] = map_for_player($campaign, (int) input('map', $_GET));
$fighters = array_filter($campaign['fighters'], fn($f) => player_sees($campaign, $f));
$order = fight_order($campaign['fighters']);
$current = $campaign['fighters'][$campaign['turn']] ?? null;
$myTurn = $current !== null && $current['mine'];
$characters = list_characters($userId);
$views = dirname(__DIR__) . '/src/views';

ob_start();
require "$views/campaign.php";
$live = live_region(ob_get_clean(), ($myTurn ? 'Your turn: ' : '') . $campaign['name']);

page_top($campaign['name'], $user, ['times.js', 'live.js', 'healing.js', 'map.js']);
?>
<p id="live-status" class="play-status" role="status"></p>
<?= $live ?>
<?php
page_bottom();
