<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$user = require_login();
$userId = (int) $user['id'];
$id = (int) input('id', $_GET);
$missing = fn() => fail(404, 'Encounter not found', 'It may have been deleted, or it belongs to someone else.');
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_post();
    try {
        if (input('do') === 'say') {
            send_message(find_encounter($userId, $id) ?? $missing(), $_POST);
            if (wants_json()) {
                send_json(['sent' => true]);
            }
            redirect("encounter.php?id=$id#chat");
        }
        $removing = input('do') === 'delete';
        flash(($removing ? remove_encounter($userId, $id) : encounter_action($userId, $id, $_POST)) ?? $missing());
        redirect($removing ? 'encounters.php' : "encounter.php?id=$id");
    } catch (InvalidArgumentException $e) {
        if (wants_json()) {
            send_json(['error' => $e->getMessage()], 422);
        }
        http_response_code(422);
        $error = $e->getMessage();
    }
}

$encounter = find_encounter($userId, $id) ?? $missing();
['fighters' => $fighters, 'state' => $state, 'events' => $events, 'players' => $players, 'mine' => $mine] = $encounter;
$names = array_column($fighters, 'name');
$title = "$names[0] vs $names[1]";
$views = dirname(__DIR__) . '/src/views';

ob_start();
require "$views/encounter.php";
$html = ob_get_clean();
if ($mine !== null) {
    if ($state['winner'] === null && $state['turn'] === $mine) {
        $title = "Your turn: $title";
    }
    $html = live_region($html, $title, event_message($events[0], $names));
}

page_top($title, $user, $mine === null ? ['healing.js'] : ['times.js', 'live.js', 'healing.js']);
if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
<p id="live-status" class="play-status" role="status"></p>
<?= $html ?>
<?php
page_bottom();
