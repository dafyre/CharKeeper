<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

// Sends one of the signed-in user's own pictures.
$user = require_login();
$picture = query('SELECT mime_type, image FROM portrait_uploads WHERE id = ? AND user_id = ?', [(int) input('id', $_GET), $user['id']])->fetch();
if (!$picture) {
    fail(404, 'Picture not found', 'It may have been removed, or it belongs to someone else.');
}
header_remove('Pragma');
header_remove('Expires');
header('Cache-Control: private, max-age=31536000, immutable'); // a picture never changes: a new one gets a new id
header('Content-Type: ' . $picture['mime_type']);
echo $picture['image'];
