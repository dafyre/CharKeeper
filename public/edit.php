<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$user = require_login();
$id = isset($_GET['id']) ? (int) input('id', $_GET) : null;
$c = $id === null ? ['is_creature' => (int) isset($_GET['creature'])] + blank_character() : find_character((int) $user['id'], $id);
if ($c === null) {
    fail(404, 'Character not found', 'It may have been deleted, or it belongs to someone else.');
}

$errors = [];
$rewards = rewards_hash($c); // sent with the form, to notice rewards from a GM that arrive in the meantime
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_post();
    $saved = $c;
    [$c, $errors] = read_character_form($_POST, (bool) $c['is_creature']);
    if ($id !== null && input('rewards') !== $rewards) {
        $c['xp'] = $saved['xp'];
        $c['items'] = $saved['items'];
        $errors[] = 'Experience or items changed while you were editing. The form now has the latest of both, and your other changes are kept. Check it and save again.';
    }
    // Kept even if something else needs fixing, so it doesn't have to be chosen and cropped again.
    $c['portrait'] = save_uploaded_portrait((int) $user['id'], $_FILES, $errors) ?? $c['portrait'];
    $removed = is_array($_POST['remove_pictures'] ?? null) ? array_filter($_POST['remove_pictures'], 'is_string') : [];
    if (!$errors) {
        if (in_array($c['portrait'], $removed, true)) {
            $c['portrait'] = '';
        }
        $savedId = save_character((int) $user['id'], $id, $c);
        if ($savedId === null) {
            fail(404, 'Character not found', 'It may have been deleted while you were editing.');
        }
        remove_uploaded_portraits((int) $user['id'], $removed);
        flash($c['name'] . ' saved.');
        redirect($c['is_creature'] ? 'creatures.php' : "character.php?id=$savedId");
    }
    http_response_code(422);
}

$slotTables = [];
foreach (['full', 'half', 'pact'] as $progression) {
    for ($level = 1; $level <= 20; $level++) {
        $slotTables[$progression][$level] = slots_for($progression, $level);
    }
}

$pictures = uploaded_portraits();
$removed ??= [];
$title = ($id === null ? 'New ' : 'Edit ') . ($c['is_creature'] ? 'creature' : 'character');
page_top($title, $user, ['edit.js']);
require dirname(__DIR__) . '/src/views/edit_form.php';
page_bottom();
