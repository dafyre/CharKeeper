<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$user = require_login();
$id = isset($_GET['id']) ? (int) input('id', $_GET) : null;
$c = $id === null ? blank_character() : find_character((int) $user['id'], $id);
if ($c === null) {
    fail(404, 'Character not found', 'It may have been deleted, or it belongs to someone else.');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_post();
    [$c, $errors] = read_character_form($_POST);
    if (!$errors) {
        $savedId = save_character((int) $user['id'], $id, $c);
        if ($savedId === null) {
            fail(404, 'Character not found', 'It may have been deleted while you were editing.');
        }
        flash($c['name'] . ' saved.');
        redirect("character.php?id=$savedId");
    }
    http_response_code(422);
}

$slotTables = [];
foreach (['full', 'half', 'pact'] as $progression) {
    for ($level = 1; $level <= 20; $level++) {
        $slotTables[$progression][$level] = slots_for($progression, $level);
    }
}

$title = $id === null ? 'New character' : 'Edit character';
page_top($title, $user, ['edit.js']);
require dirname(__DIR__) . '/src/views/edit_form.php';
page_bottom();
