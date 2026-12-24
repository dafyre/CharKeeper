<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

// Sends a campaign's map picture to the people in that campaign.
$user = require_login();
[$type, $image] = find_map_picture((int) $user['id'], (int) input('id', $_GET))
    ?? fail(404, 'Map not found', 'It may have been replaced, or you aren’t in its campaign.');
header_remove('Pragma');
header_remove('Expires');
header('Cache-Control: private, max-age=31536000, immutable'); // a new map gets a new id
header('Content-Type: ' . $type);
echo $image;
