<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

// Sends one of the signed-in user's own pictures, the one their opponent fights with
// in an encounter they share, or one a character uses in a campaign they are in.
$user = require_login();
$owner = (int) $user['id'];
if (input('encounter', $_GET) !== '') {
    $encounter = find_encounter($owner, (int) input('encounter', $_GET));
    $side = $encounter === null ? false : array_search('upload-' . (int) input('id', $_GET), array_column($encounter['fighters'], 'portrait'), true);
    $owner = $side === false ? 0 : ($encounter['player_ids'][$side] ?? 0);
} elseif (input('campaign', $_GET) !== '') {
    $owner = campaign_picture_owner($owner, (int) input('campaign', $_GET), (int) input('id', $_GET));
}
$picture = query('SELECT mime_type, image FROM portrait_uploads WHERE id = ? AND user_id = ?', [(int) input('id', $_GET), $owner])->fetch();
if (!$picture) {
    fail(404, 'Picture not found', 'It may have been removed, or it belongs to someone else.');
}
header_remove('Pragma');
header_remove('Expires');
header('Cache-Control: private, max-age=31536000, immutable'); // a picture never changes: a new one gets a new id
header('Content-Type: ' . $picture['mime_type']);
echo $picture['image'];
