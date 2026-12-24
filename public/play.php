<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

// Changes made during play: damage, healing, rests, spell slots, coins.
// sheet.js calls this in the background; without JavaScript it redirects back.

$user = require_login();
require_valid_post();
$id = (int) input('id');

try {
    $message = play_action((int) $user['id'], $id, $_POST);
} catch (InvalidArgumentException $e) {
    if (wants_json()) {
        send_json(['error' => $e->getMessage()], 422);
    }
    flash($e->getMessage());
    redirect("character.php?id=$id");
}
if ($message === null) {
    fail(404, 'Character not found', 'It may have been deleted, or it belongs to someone else.');
}
if (!wants_json()) {
    flash($message);
    redirect("character.php?id=$id");
}

$c = find_character((int) $user['id'], $id);
$rolls = list_rolls($id, RECENT_ROLLS + 1);
$html = [];
foreach (['vitals', 'slots', 'rolls'] as $part) {
    ob_start();
    require dirname(__DIR__) . "/src/views/$part.php";
    $html[$part] = ob_get_clean();
}
send_json(['message' => $message, 'html' => $html]);
