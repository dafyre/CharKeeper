<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

// Sends a campaign's map picture to the people in that campaign, with the fog painted on for players.
$user = require_login();
session_write_close(); // painting takes a moment, and shouldn't hold up this user's other requests
[$type, $image, $fog] = find_map_picture((int) $user['id'], (int) input('id', $_GET), input('gm', $_GET) === '1')
    ?? fail(404, 'Map not found', 'It may have been replaced, or you aren’t in its campaign.');
header_remove('Pragma');
header_remove('Expires');
// A new map gets a new id, and new fog a new version. If the fog has just changed, this isn't what the address says.
header('Cache-Control: private, ' . (input('fog', $_GET) === $fog ? 'max-age=31536000, immutable' : 'no-store'));
header('Content-Type: ' . $type);
echo $image;
