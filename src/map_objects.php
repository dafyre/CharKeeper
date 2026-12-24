<?php
declare(strict_types=1);

// Things a GM puts on a campaign's map, such as treasure chests, doors and traps.
// Players only see where they are, never what's inside or the GM's notes.

// Ones with 'links' can lead to another map. See maps.php.
// The pictures are in public/assets/objects. Ones that open have a second picture, ending in "-open".
const OBJECT_KINDS = [
    'chest'    => ['label' => 'Treasure chest', 'opens' => true, 'links' => false],
    'door'     => ['label' => 'Door', 'opens' => true, 'links' => true],
    'trap'     => ['label' => 'Trap', 'opens' => false, 'links' => false],
    'barrel'   => ['label' => 'Barrel', 'opens' => false, 'links' => false],
    'campfire' => ['label' => 'Campfire', 'opens' => false, 'links' => false],
    'stairs'   => ['label' => 'Stairs', 'opens' => false, 'links' => true],
    'portal'   => ['label' => 'Portal', 'opens' => false, 'links' => true],
    'signpost' => ['label' => 'Signpost', 'opens' => false, 'links' => false],
    'marker'   => ['label' => 'Marker', 'opens' => false, 'links' => false],
];
const MAX_OBJECTS = 100; // in one campaign

/** The objects in a campaign: 'o' and an id => the row, with the same keys as fighters where they share code. */
function campaign_objects(int $campaignId, array $maps, array $openMaps): array
{
    $objects = [];
    foreach (query('SELECT * FROM campaign_objects WHERE campaign_id = ? ORDER BY name, id', [$campaignId]) as $row) {
        $objects["o{$row['id']}"] = [
            'key' => "o{$row['id']}", 'is_object' => true, 'is_character' => false, 'mine' => false,
            'contents' => from_json($row['contents']),
        ] + hidden_reasons($row, $maps, $openMaps) + $row;
    }
    return $objects;
}

function object_picture(array $object): string
{
    return "assets/objects/{$object['kind']}" . ($object['opened'] && OBJECT_KINDS[$object['kind']]['opens'] ? '-open' : '') . '.svg';
}

/** What's inside, in words. Empty when there's nothing. */
function contents_words(array $contents): array
{
    $words = [];
    foreach ($contents['coins'] as $coin => $amount) {
        $words["coin:$coin"] = number_format($amount) . ' ' . strtolower(COINS[$coin]);
    }
    foreach ($contents['items'] as $i => $item) {
        $words["item:$i"] = $item['name'] . ($item['quantity'] > 1 ? " ×{$item['quantity']}" : '');
    }
    return $words;
}

// Actions, called from campaign_action()

function read_contents(array $post): array
{
    $coins = [];
    foreach (COINS as $coin => $label) {
        $amount = input($coin, $post) === '' ? 0 : play_number($post, $coin, 'the ' . strtolower($label), 0, MAX_COINS);
        if ($amount > 0) {
            $coins[$coin] = $amount;
        }
    }
    return ['coins' => $coins, 'items' => read_reward_items($post)];
}

function read_object(array $post): array
{
    $kind = input('kind', $post);
    if (!isset(OBJECT_KINDS[$kind])) {
        throw new InvalidArgumentException('Choose what to add.');
    }
    return [
        'kind'     => $kind,
        'name'     => campaign_text($post, 'name', 'The name', 70) ?: OBJECT_KINDS[$kind]['label'],
        'notes'    => campaign_text($post, 'notes', 'The notes', 500),
        'contents' => to_json(read_contents($post)),
    ];
}

function posted_object(array $campaign, array $post): array
{
    return $campaign['objects'][input('who', $post)] ?? throw new InvalidArgumentException('That isn’t in this campaign any more.');
}

function add_object(array $campaign, array $post): string
{
    $o = read_object($post);
    if (count($campaign['objects']) >= MAX_OBJECTS) {
        throw new InvalidArgumentException('A campaign can have ' . MAX_OBJECTS . ' objects at a time. Remove some first.');
    }
    query(
        'INSERT INTO campaign_objects (campaign_id, kind, name, notes, contents, hidden) VALUES (?, ?, ?, ?, ?, ?)',
        [$campaign['id'], $o['kind'], $o['name'], $o['notes'], $o['contents'], (int) isset($post['hidden'])]
    );
    $message = "{$o['name']} added. Press “Place {$o['name']}” under the map to put it down.";
    if (input('to', $post) === '') {
        return $message;
    }
    $added = 'o' . db()->lastInsertId();
    $campaign['objects'] = campaign_objects($campaign['id'], $campaign['maps'], $campaign['open_maps']);
    return "$message " . connect_object($campaign, ['who' => $added] + $post);
}

function save_object(array $campaign, array $post): string
{
    $o = posted_object($campaign, $post);
    // Someone may have been given part of it while this form was open.
    if (input('base', $post) !== md5(to_json($o['contents']))) {
        throw new InvalidArgumentException("What’s in {$o['name']} has changed. Reload the page and try again.");
    }
    $values = read_object($post);
    update_fighter($o, $values);
    if (!OBJECT_KINDS[$values['kind']]['links']) {
        disconnect_object($campaign, $o);
    }
    return "{$values['name']} saved.";
}

function open_object(array $campaign, bool $open, array $post): string
{
    $o = posted_object($campaign, $post);
    if (!OBJECT_KINDS[$o['kind']]['opens']) {
        throw new InvalidArgumentException('That doesn’t open.');
    }
    foreach (array_filter([$o, other_end($campaign, $o)]) as $side) { // a door between two maps is the same door
        update_fighter($side, ['opened' => (int) $open]);
    }
    $message = "{$o['name']} is " . ($open ? 'open.' : 'closed.');
    add_campaign_log($campaign['id'], null, $message, $o['hidden'] || $o['map_x'] === null);
    return $message;
}

function show_object(array $campaign, bool $show, array $post): string
{
    $o = posted_object($campaign, $post);
    update_fighter($o, ['hidden' => (int) !$show]);
    return $show ? "Players can see {$o['name']} when it’s on the map." : "{$o['name']} is hidden from players.";
}

function remove_object(array $campaign, array $post): string
{
    $o = posted_object($campaign, $post);
    disconnect_object($campaign, $o);
    query('DELETE FROM campaign_objects WHERE id = ?', [$o['id']]);
    return "{$o['name']} removed.";
}

/** Give the ticked things inside to one character, or split the coins between the players' characters. */
function give_contents(array $campaign, array $post): string
{
    $o = posted_object($campaign, $post);
    if (input('base', $post) !== md5(to_json($o['contents']))) {
        throw new InvalidArgumentException("What’s in {$o['name']} has changed, so nothing was given. Check it and try again.");
    }
    $ticked = is_array($post['give'] ?? null) ? $post['give'] : [];
    $characters = array_filter($campaign['fighters'], fn($f) => $f['is_character']);
    $for = input('for', $post);
    $receivers = $for === 'all' ? array_filter($characters, fn($f) => !$f['is_gm']) : array_intersect_key($characters, [$for => true]);
    if (!$receivers) {
        throw new InvalidArgumentException('Choose who gets it.');
    }
    $left = $o['contents'];
    $rewards = ['coins_for' => 'split', 'items' => []];
    foreach ($o['contents']['coins'] as $coin => $amount) {
        if (isset($ticked["coin:$coin"])) {
            $rewards[$coin] = (string) $amount;
            unset($left['coins'][$coin]);
        }
    }
    foreach ($o['contents']['items'] as $i => $item) {
        if (isset($ticked["item:$i"])) {
            $rewards['items'][] = ['quantity' => (string) $item['quantity'], 'for' => $for] + $item;
            unset($left['items'][$i]);
        }
    }
    if ($left === $o['contents']) {
        throw new InvalidArgumentException('Tick what to give.');
    }
    if ($for === 'all' && $rewards['items']) {
        throw new InvalidArgumentException('Only coins can be split. Choose one character for the items.');
    }
    $left['items'] = array_values($left['items']);
    $messages = [...reward_coins($receivers, $rewards), ...reward_items($receivers, $rewards)];
    update_fighter($o, ['contents' => to_json($left)] + (OBJECT_KINDS[$o['kind']]['opens'] ? ['opened' => 1] : []));
    foreach ($messages as $message) {
        add_campaign_log($campaign['id'], null, "{$o['name']}: $message");
    }
    return implode(' ', $messages);
}
