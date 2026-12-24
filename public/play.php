<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

// Changes made during play: damage, healing, rests, spell slots, coins, healing items.
// sheet.js calls this in the background; without JavaScript it redirects back.

$user = require_login();
$sendParts = function (int $id, array $parts, string $message) use ($user): never {
    $c = find_character((int) $user['id'], $id) ?? fail(404, 'Character not found', 'It may have been deleted, or it belongs to someone else.');
    $rolls = list_rolls($id, RECENT_ROLLS + 1);
    $html = [];
    foreach ($parts as $part) {
        ob_start();
        require dirname(__DIR__) . "/src/views/$part.php";
        $html[$part] = ob_get_clean();
    }
    send_json(['message' => $message, 'html' => $html]);
};

// In a campaign the GM can change hit points and coins too, so sheet.js asks how things stand.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && wants_json()) {
    session_abort(); // asking in the background must not overwrite what another request saves
    $sendParts((int) input('id', $_GET), ['vitals', 'slots', 'coins', 'items'], '');
}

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

$sendParts($id, ['vitals', 'slots', 'rolls', 'coins', 'items'], $message);
