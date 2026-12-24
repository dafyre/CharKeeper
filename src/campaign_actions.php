<?php
declare(strict_types=1);

// Everything that changes a campaign. Actions throw InvalidArgumentException with a message for the user.

// Who can do what. The checks are here, not in the pages, which only leave out buttons that wouldn't work.
const CAMPAIGN_ACTIONS = [
    'join' => 'invited', 'decline' => 'invited',
    'say' => 'player', 'roll' => 'player', 'bring' => 'player', 'leave' => 'player', 'move' => 'player', 'travel' => 'player', 'next' => 'player', 'act' => 'player',
    'scene' => 'gm_mode', 'gm_notes' => 'gm_mode', 'start_fight' => 'gm_mode', 'end_fight' => 'gm_mode', 'back' => 'gm_mode',
    'initiative' => 'gm_mode', 'sit_out' => 'gm_mode', 'damage' => 'gm_mode', 'heal' => 'gm_mode', 'temp' => 'gm_mode',
    'creature_use' => 'gm_mode', 'creature_rest' => 'gm_mode', 'creature_add' => 'gm_mode', 'creature_save' => 'gm_mode', 'creature_show' => 'gm_mode', 'creature_hide' => 'gm_mode',
    'creature_remove' => 'gm_mode', 'off_map' => 'gm_mode', 'icon_size' => 'gm_mode',
    'object_add' => 'gm_mode', 'object_save' => 'gm_mode', 'object_open' => 'gm_mode', 'object_close' => 'gm_mode',
    'object_show' => 'gm_mode', 'object_hide' => 'gm_mode', 'object_remove' => 'gm_mode', 'object_give' => 'gm_mode',
    'fog_on' => 'gm_mode', 'fog_off' => 'gm_mode', 'fog_paint' => 'gm_mode', 'fog_party' => 'gm_mode', 'fog_clear' => 'gm_mode', 'fog_cover' => 'gm_mode',
    'object_connect' => 'gm_mode', 'object_disconnect' => 'gm_mode',
    'map' => 'gm_mode', 'map_remove' => 'gm_mode', 'map_name' => 'gm_mode', 'invite' => 'gm', 'allow' => 'gm', 'disallow' => 'gm', 'remove_player' => 'gm',
    'make_gm' => 'gm', 'stop_gm' => 'gm', 'details' => 'gm', 'delete' => 'gm',
];

/** Do one thing in a campaign. Returns a message, or null if this user isn't in the campaign. */
function campaign_action(int $userId, int $id, array $post, array $files = []): ?string
{
    return transaction(function () use ($userId, $id, $post, $files): ?string {
        $campaign = find_campaign($userId, $id, true);
        if ($campaign === null) {
            return null;
        }
        $action = input('do', $post);
        $campaign['map'] = $campaign['maps'][(int) input('map', $post)] ?? null; // forms about a map say which
        $needs = CAMPAIGN_ACTIONS[$action] ?? throw new InvalidArgumentException('CharKeeper doesn’t know that action.');
        $allowed = match ($needs) {
            'invited' => !$campaign['joined'],
            'player'  => $campaign['joined'],
            'gm_mode' => $campaign['gm_mode'],
            'gm'      => $campaign['is_gm'],
        };
        if (!$allowed) {
            throw new InvalidArgumentException(match ($needs) {
                'invited' => 'You have already joined this campaign.',
                'player'  => 'Accept the invitation first.',
                'gm_mode' => 'Only players with GM mode can do that.',
                'gm'      => 'Only a GM can do that.',
            });
        }
        return match ($action) {
            'join'            => join_campaign($campaign, $post),
            'decline'         => leave_campaign($campaign, $userId, 'Invitation declined.'),
            'leave'           => leave_campaign($campaign, $userId, "You left {$campaign['name']}. Your characters from it are with your own now."),
            'say'             => say_in_campaign($campaign, $post),
            'roll'            => roll_in_campaign($campaign, $post),
            'bring'           => bring_character($campaign, $post),
            'move'            => move_icon($campaign, $post),
            'off_map'         => take_off_map($campaign, $post),
            'icon_size'       => set_icon_size($campaign, $post),
            'scene'           => save_campaign_text($campaign, 'scene', 'The scene', $post),
            'gm_notes'        => save_campaign_text($campaign, 'gm_notes', 'The GM notes', $post),
            'start_fight'     => start_fight($campaign, $post),
            'act'             => act_in_fight($campaign, $post),
            'next', 'back'    => move_turn($campaign, $action, $post),
            'end_fight'       => finish_fight($campaign, $post),
            'initiative'      => set_initiative($campaign, $post),
            'sit_out'         => sit_out($campaign, $post),
            'damage', 'heal', 'temp' => change_hit_points($campaign, $action, $post),
            'creature_use'    => use_creature($campaign, $post),
            'creature_rest'   => rest_creature($campaign, $post),
            'creature_add'    => add_creatures($campaign, $post),
            'creature_save'   => save_creature($campaign, $post),
            'creature_show', 'creature_hide' => show_creature($campaign, $action === 'creature_show', $post),
            'creature_remove' => remove_creature($campaign, $post),
            'map'             => save_map($campaign, $post, $files),
            'object_add'      => add_object($campaign, $post),
            'object_save'     => save_object($campaign, $post),
            'object_open', 'object_close' => open_object($campaign, $action === 'object_open', $post),
            'object_show', 'object_hide' => show_object($campaign, $action === 'object_show', $post),
            'object_remove'   => remove_object($campaign, $post),
            'object_give'     => give_contents($campaign, $post),
            'object_connect'  => connect_object($campaign, $post),
            'object_disconnect' => disconnect_object($campaign, posted_object($campaign, $post)),
            'travel'          => travel($campaign, $post),
            'map_name'        => rename_map($campaign, $post),
            'map_remove'      => remove_map($campaign),
            'fog_on', 'fog_off' => set_fog($campaign, $action === 'fog_on'),
            'fog_paint', 'fog_party', 'fog_clear', 'fog_cover' => change_fog($campaign, $action, $post),
            'invite'          => invite_player($campaign, $post),
            'allow', 'disallow' => set_gm_mode($campaign, $action === 'allow', $post),
            'remove_player'   => remove_player($campaign, $post),
            'make_gm', 'stop_gm' => set_gm_character($campaign, $action === 'make_gm', $post),
            'details'         => save_campaign_details($campaign, $post),
            'delete'          => delete_campaign($campaign),
        };
    });
}

/** Text from a form, checked for length. */
function campaign_text(array $post, string $key, string $label, int $max, bool $required = false): string
{
    $errors = [];
    $text = read_text(input($key, $post), $label, $max, $errors);
    if ($errors) {
        throw new InvalidArgumentException($errors[0]);
    }
    if ($required && $text === '') {
        throw new InvalidArgumentException("$label can’t be empty.");
    }
    return $text;
}

// Joining and leaving

/** Start a campaign with one of your characters as its GM. Returns its id. */
function create_campaign(int $userId, array $post): int
{
    $name = campaign_text($post, 'name', 'The campaign’s name', 80, true);
    $description = campaign_text($post, 'description', 'The description', 500);
    return transaction(function () use ($userId, $post, $name, $description): int {
        query("INSERT INTO campaigns (name, description, scene, gm_notes) VALUES (?, ?, '', '')", [$name, $description]);
        $id = (int) db()->lastInsertId();
        query('INSERT INTO campaign_members (campaign_id, user_id, joined, gm_mode) VALUES (?, ?, 1, 1)', [$id, $userId]);
        copy_to_campaign($userId, (int) input('character', $post), $id, true);
        return $id;
    });
}

/** Copy one of a user's own characters into a campaign, just as it is now. Returns its name. */
function copy_to_campaign(int $userId, int $characterId, int $campaignId, bool $isGm = false): string
{
    $c = find_character($userId, $characterId);
    if ($c === null || $c['campaign_id'] !== null || $c['is_creature']) {
        throw new InvalidArgumentException('Choose one of your characters.');
    }
    $copyId = save_character($userId, null, $c);
    // save_character() starts a character fresh, so bring over what has changed in play.
    $columns = ['current_hp', 'temp_hp', 'hit_dice_used', 'death_successes', 'death_failures', 'inspiration', ...array_keys(COINS)];
    $assignments = implode(', ', array_map(fn($column) => "$column = ?", $columns));
    query(
        "UPDATE characters SET $assignments, campaign_id = ?, is_gm = ? WHERE id = ?",
        [...array_map(fn($column) => $c[$column], $columns), $campaignId, (int) $isGm, $copyId]
    );
    foreach ($c['slots'] as $level => $slot) {
        query('UPDATE spell_slots SET used = ? WHERE character_id = ? AND level = ?', [$slot['used'], $copyId, $level]);
    }
    return $c['name'];
}

function join_campaign(array $campaign, array $post): string
{
    query('UPDATE campaign_members SET joined = 1 WHERE campaign_id = ? AND user_id = ?', [$campaign['id'], $campaign['user_id']]);
    $with = '';
    if (input('character', $post) !== '') {
        $with = ' with ' . copy_to_campaign($campaign['user_id'], (int) input('character', $post), $campaign['id']);
    }
    add_campaign_log($campaign['id'], null, $campaign['members'][$campaign['user_id']]['username'] . " joined$with.");
    return "You joined {$campaign['name']}$with.";
}

function bring_character(array $campaign, array $post): string
{
    if (count(array_filter($campaign['fighters'], fn($f) => $f['mine'])) >= MAX_PARTY_EACH) {
        throw new InvalidArgumentException('You can have ' . MAX_PARTY_EACH . ' characters in one campaign.');
    }
    $name = copy_to_campaign($campaign['user_id'], (int) input('character', $post), $campaign['id']);
    add_campaign_log($campaign['id'], null, "$name joined the campaign.");
    return "$name joined the campaign.";
}

/** Stops with a message if the campaign would be left without a GM character. */
function require_other_gm(array $campaign, callable $isLeaving): void
{
    foreach ($campaign['characters'] as $c) {
        if ($c['is_gm'] === 1 && !$isLeaving($c)) {
            return;
        }
    }
    throw new InvalidArgumentException('Every campaign needs at least one GM. Make another character the GM first.');
}

/** Take a member out. Their characters become ordinary ones on their own list, so nothing they've earned is lost. */
function leave_campaign(array $campaign, int $userId, string $message): string
{
    if ($campaign['members'][$userId]['joined'] === 1) {
        require_other_gm($campaign, fn($c) => $c['user_id'] === $userId);
        $leaving = array_filter($campaign['characters'], fn($c) => $c['user_id'] === $userId);
        release_characters($campaign, $leaving);
        add_campaign_log($campaign['id'], null, "{$campaign['members'][$userId]['username']} left the campaign.");
    }
    query('DELETE FROM campaign_members WHERE campaign_id = ? AND user_id = ?', [$campaign['id'], $userId]);
    return $message;
}

function release_characters(array $campaign, array $characters): void
{
    take_out_of_fight($campaign, array_map(fn($c) => "c{$c['id']}", array_values($characters)));
    foreach ($characters as $c) {
        // The campaign's name tells it apart from the character it was copied from.
        $name = mb_substr($c['name'], 0, max(20, 77 - mb_strlen($campaign['name']))) . " ({$campaign['name']})";
        query(
            'UPDATE characters SET name = ?, campaign_id = NULL, is_gm = 0, initiative = NULL, map_id = NULL, map_x = NULL, map_y = NULL WHERE id = ?',
            [mb_substr($name, 0, 80), $c['id']]
        );
    }
}

/** Used by delete_character() for a copy that plays in a campaign. */
function delete_campaign_character(int $userId, int $campaignId, int $characterId): bool
{
    return transaction(function () use ($userId, $campaignId, $characterId): bool {
        $campaign = find_campaign($userId, $campaignId, true);
        $c = $campaign['characters'][$characterId] ?? null;
        if ($c === null || $c['user_id'] !== $userId) {
            return false;
        }
        require_other_gm($campaign, fn($other) => $other['id'] === $characterId);
        take_out_of_fight($campaign, ["c$characterId"]);
        query('DELETE FROM characters WHERE id = ?', [$characterId]);
        return true;
    });
}

// Managing players

function invite_player(array $campaign, array $post): string
{
    $user = query('SELECT id, username FROM users WHERE username = ?', [mb_substr(input('username', $post), 0, 33)])->fetch();
    if (!$user) {
        throw new InvalidArgumentException('No player has that username. Check the spelling with them.');
    }
    if (isset($campaign['members'][$user['id']])) {
        throw new InvalidArgumentException("{$user['username']} is already on the list.");
    }
    query(
        'INSERT INTO campaign_members (campaign_id, user_id, gm_mode) VALUES (?, ?, ?)',
        [$campaign['id'], $user['id'], (int) isset($post['gm_mode'])]
    );
    return "Invited {$user['username']}. They’ll see it on their Campaigns page.";
}

function posted_member(array $campaign, array $post): array
{
    return $campaign['members'][(int) input('member', $post)] ?? throw new InvalidArgumentException('That player isn’t in this campaign any more.');
}

function set_gm_mode(array $campaign, bool $allow, array $post): string
{
    $member = posted_member($campaign, $post);
    query('UPDATE campaign_members SET gm_mode = ? WHERE campaign_id = ? AND user_id = ?', [(int) $allow, $campaign['id'], $member['user_id']]);
    return $member['username'] . ($allow ? ' can open GM mode.' : ' can’t open GM mode any more.');
}

function remove_player(array $campaign, array $post): string
{
    $member = posted_member($campaign, $post);
    if ($member['user_id'] === $campaign['user_id']) {
        throw new InvalidArgumentException('To leave, use the campaign’s own page.');
    }
    return leave_campaign($campaign, $member['user_id'], "{$member['username']} is out of the campaign.");
}

function set_gm_character(array $campaign, bool $isGm, array $post): string
{
    $c = $campaign['characters'][(int) input('character', $post)] ?? throw new InvalidArgumentException('That character isn’t in this campaign any more.');
    if (!$isGm) {
        require_other_gm($campaign, fn($other) => $other['id'] === $c['id']);
    }
    query('UPDATE characters SET is_gm = ? WHERE id = ?', [(int) $isGm, $c['id']]);
    return $isGm ? "{$c['name']} is a GM, so {$c['username']} can run and manage this campaign." : "{$c['name']} isn’t a GM any more.";
}

function save_campaign_details(array $campaign, array $post): string
{
    query('UPDATE campaigns SET name = ?, description = ? WHERE id = ?', [
        campaign_text($post, 'name', 'The campaign’s name', 80, true),
        campaign_text($post, 'description', 'The description', 500),
        $campaign['id'],
    ]);
    return 'Campaign details saved.';
}

function delete_campaign(array $campaign): string
{
    release_characters($campaign, $campaign['characters']);
    query('DELETE FROM campaigns WHERE id = ?', [$campaign['id']]);
    return "{$campaign['name']} was deleted. Its characters went back to their players.";
}

// At the table

/** Save text that several people can edit. 'base' is a hash of the text the editor started from. */
function save_campaign_text(array $campaign, string $column, string $label, array $post): string
{
    $text = campaign_text($post, $column, $label, MAX_TEXT);
    if ($text !== $campaign[$column]) {
        if (input('base', $post) !== md5($campaign[$column])) {
            throw new InvalidArgumentException("$label changed while you were writing, so yours wasn’t saved. Copy your text, then reload the page to see the new version.");
        }
        query("UPDATE campaigns SET $column = ? WHERE id = ?", [$text, $campaign['id']]); // the column comes from campaign_action()
    }
    return "$label " . ($column === 'scene' ? 'is saved. Players can see it now.' : 'are saved.');
}

function say_in_campaign(array $campaign, array $post): string
{
    add_campaign_log($campaign['id'], $campaign['user_id'], campaign_text($post, 'message', 'The message', MAX_MESSAGE, true));
    return '';
}

function roll_in_campaign(array $campaign, array $post): string
{
    $dice = read_dice($post, 'dice', 'the dice');
    if ($dice === '') {
        throw new InvalidArgumentException('Enter some dice, such as 1d20+5.');
    }
    $label = campaign_text($post, 'label', 'What the roll is for', 80);
    $result = ($label === '' ? '' : "$label: ") . 'rolled ' . roll_dice($dice, false) . " on $dice.";
    $secret = $campaign['gm_mode'] && isset($post['secret']);
    add_campaign_log($campaign['id'], $campaign['user_id'], $result, $secret);
    return ucfirst($result);
}

function posted_fighter(array $campaign, array $post): array
{
    return $campaign['fighters'][input('who', $post)] ?? throw new InvalidArgumentException('They aren’t in this campaign any more.');
}

/** A fighter, or an object such as a chest: anything that can stand on the map. */
function posted_piece(array $campaign, array $post): array
{
    return $campaign['objects'][input('who', $post)] ?? posted_fighter($campaign, $post);
}

/** Change columns of a character, creature or object. Column names never come from the request. */
function update_fighter(array $fighter, array $values): void
{
    $assignments = implode(', ', array_map(fn($column) => "$column = ?", array_keys($values)));
    $table = isset($fighter['is_object']) ? 'campaign_objects' : ($fighter['is_character'] ? 'characters' : 'campaign_creatures');
    query("UPDATE $table SET $assignments WHERE id = ?", [...array_values($values), $fighter['id']]);
}

function change_hit_points(array $campaign, string $effect, array $post): string
{
    $f = posted_fighter($campaign, $post);
    $dice = read_dice($post, 'amount', 'the amount');
    if ($dice === '') {
        throw new InvalidArgumentException('Enter an amount, such as 7 or 2d6+3.');
    }
    $amount = max(0, min(9999, roll_dice($dice, false)));
    $after = apply_hit_points($f, $effect, $amount);
    $message = match ($effect) {
        'damage' => "{$f['name']} takes $amount damage" . ($after['current_hp'] === 0 ? ' and is down.' : '.'),
        'heal'   => "{$f['name']} heals $amount.",
        'temp'   => "{$f['name']} has $amount temporary hit points.",
    };
    add_campaign_log($campaign['id'], null, $message, $f['hidden']);
    return $message;
}

/** Damage or heal a character or creature. Returns their hit points afterwards. */
function apply_hit_points(array $f, string $effect, int $amount): array
{
    // Read again under a lock, because the player may be changing the same sheet.
    $table = $f['is_character'] ? 'characters' : 'campaign_creatures';
    $columns = 'current_hp, max_hp, temp_hp' . ($f['is_character'] ? ', death_successes, death_failures' : '');
    $now = query("SELECT $columns FROM $table WHERE id = ? FOR UPDATE", [$f['id']])->fetch();
    if (!$now) {
        throw new InvalidArgumentException('They aren’t in this campaign any more.');
    }
    $after = match ($effect) {
        'damage' => take_damage($now, $amount),
        'heal'   => heal($now, $amount),
        'temp'   => ['temp_hp' => $amount] + $now,
    };
    update_fighter($f, array_intersect_key($after, $now));
    return $after;
}

// Fights

function start_fight(array $campaign, array $post): string
{
    if ($campaign['round'] > 0) {
        throw new InvalidArgumentException('A fight is already on.');
    }
    $joining = is_array($post['join'] ?? null) ? $post['join'] : [];
    $typed = is_array($post['initiative'] ?? null) ? $post['initiative'] : [];
    $fighters = $campaign['fighters'];
    foreach ($fighters as $key => $f) {
        $fighters[$key]['initiative'] = isset($joining[$key]) ? read_initiative($typed, $key, $f) : null;
    }
    $order = fight_order($fighters);
    if (!$order) {
        throw new InvalidArgumentException('Choose who is in the fight.');
    }
    foreach ($fighters as $f) {
        update_fighter($f, ['initiative' => $f['initiative']]);
    }
    $names = array_map(fn($key) => "{$fighters[$key]['name']} {$fighters[$key]['initiative']}", array_filter($order, fn($key) => !$fighters[$key]['hidden']));
    add_campaign_log($campaign['id'], null, 'A fight starts. Initiative: ' . implode(', ', $names) . '.');
    return set_turn($campaign, $order[0], 1);
}

/** A typed-in initiative total, or a roll when it's blank. */
function read_initiative(array $source, string $key, array $fighter): int
{
    if (input($key, $source) === '') {
        return random_int(1, 20) + $fighter['bonus'];
    }
    return play_number($source, $key, "the initiative for {$fighter['name']}", -20, 60);
}

function set_turn(array $campaign, string $turn, int $round): string
{
    query('UPDATE campaigns SET turn = ?, round = ? WHERE id = ?', [$turn, $round, $campaign['id']]);
    $f = $campaign['fighters'][$turn];
    $message = "Round $round: {$f['name']}’s turn.";
    add_campaign_log($campaign['id'], null, $message, $f['hidden']);
    return $message;
}

/** Stops with a message unless this user can act for whoever's turn it is, and the form was made during that turn. */
function require_turn(array $campaign, array $post): void
{
    if ($campaign['round'] === 0) {
        throw new InvalidArgumentException('No fight is on.');
    }
    // Catches double clicks, and two people ending the same turn.
    if (input('turn', $post) !== $campaign['turn'] || (int) input('round', $post) !== $campaign['round']) {
        throw new InvalidArgumentException('The turn had already moved on, so nothing was done.');
    }
    if (!$campaign['gm_mode'] && !($campaign['fighters'][$campaign['turn']]['mine'] ?? false)) {
        throw new InvalidArgumentException('It isn’t your turn.');
    }
}

/**
 * Attack, cast a spell or use a healing item with the character whose turn it is. The rules are the same as in
 * encounters.php, with the character as side 0 and the target as side 1.
 */
function act_in_fight(array $campaign, array $post): string
{
    require_turn($campaign, $post);
    $actor = $campaign['fighters'][$campaign['turn']];
    if (!can_act($actor)) {
        throw new InvalidArgumentException('That creature has no attacks saved. Use Damage on whoever it hits.');
    }
    $target = $campaign['fighters'][input('target', $post)] ?? null;
    if ($target === null || $target['initiative'] === null || (!$campaign['gm_mode'] && !player_sees($campaign, $target))) {
        throw new InvalidArgumentException('Choose a target who is in the fight.');
    }
    [$kind, $which] = explode(':', input('what', $post), 2) + [1 => ''];
    $effect = input('effect', $post);
    if ($target['key'] === $actor['key'] && $kind !== 'item' && !($kind === 'spell' && in_array($effect, ['heal', 'none'], true))) {
        throw new InvalidArgumentException('Choose someone else to attack.');
    }

    // The player may be changing the same sheet, so lock it before reading what's left.
    // Creatures only change through the campaign, which is locked already.
    $now = $actor['is_character'] ? query('SELECT current_hp FROM characters WHERE id = ? FOR UPDATE', [$actor['id']])->fetch() : $actor;
    if (!$now || $now['current_hp'] === 0) {
        throw new InvalidArgumentException("{$actor['name']} is down and can’t act.");
    }
    if ($kind === 'item') {
        return use_item_in_fight($campaign, $actor, $target, (int) $which, $post);
    }
    $c = fighter_sheet($actor);
    $slots = $c['slots'];
    if ($actor['is_character']) {
        foreach (query('SELECT level, total, used FROM spell_slots WHERE character_id = ? ORDER BY level FOR UPDATE', [$c['id']]) as $slot) {
            $slots[$slot['level']] = ['total' => $slot['total'], 'used' => $slot['used']];
        }
    }
    if (input('slot', $post) === 'none') { // a spell whose slot is already spent, such as on its next target
        $slots = [];
    }
    $fighters = [$c, $target['is_character'] ? $target : creature_as_fighter($target)];
    $side = fn(array $f): array => ['current_hp' => $f['current_hp'], 'max_hp' => $f['max_hp'], 'temp_hp' => $f['temp_hp'], 'slots' => []];
    $state = ['turn' => 0, 'sides' => [['slots' => $slots] + $side($c), $side($target)]];
    $form = ['slot' => input('slot', $post) === 'none' ? '' : input('slot', $post), 'mode' => input('mode', $post)];

    if ($kind === 'attack') {
        foreach (['d20', 'extra', 'extra_damage'] as $field) {
            $form[$field] = input($field, $post);
        }
        [$event, $state] = encounter_attack($fighters, $state, ['attack' => $which, 'damage' => input('amount', $post)] + $form);
        if ($event['amount'] !== null && input('amount', $post) !== '') {
            // Here a typed amount is what the dice showed, so the attack's own bonus still has to go on.
            $attack = own_attacks($c)[$which] ?? general_attacks($c)[$which];
            $event['amount'] = max(0, $event['amount'] + damage_bonus($attack, derived_stats($c)));
        }
        $event['by_hand'] = by_hand($post, ['d20' => 'd20', 'extra' => 'extra to hit', 'amount' => 'damage dice', 'extra_damage' => 'extra damage']);
    } elseif ($kind === 'spell') {
        if ($c['spell_ability'] === null) {
            throw new InvalidArgumentException("Choose a spellcasting ability on {$c['name']}’s sheet first.");
        }
        // The save is the target's roll, so the caster can't type it in.
        [$event, $state] = encounter_spell($fighters, $state, [
            'spell' => $which, 'effect' => $effect, 'save' => input('save', $post), 'amount' => input('amount', $post),
            'extra' => (string) ($target['is_character'] ? 0 : $target['save_bonus']),
        ] + $form);
        $event['by_hand'] = by_hand($post, ['amount' => 'amount']);
    } else {
        throw new InvalidArgumentException('Choose an attack, a spell or an item.');
    }

    if ($event['slot'] !== null) {
        $slots = $state['sides'][0]['slots'];
        if ($actor['is_character']) {
            query('UPDATE spell_slots SET used = ? WHERE character_id = ? AND level = ?', [$slots[$event['slot']]['used'], $c['id'], $event['slot']]);
        } else {
            update_fighter($actor, ['sheet' => to_json(['slots' => $slots] + from_json($actor['sheet']))]);
        }
    }
    $after = $event['amount'] === null ? null : apply_hit_points($target, $event['effect'], $event['amount']);
    $message = act_message($event, $c['name'], $target['name'], $after);
    add_campaign_log($campaign['id'], $campaign['user_id'], $message, $target['hidden'] || $actor['hidden']);
    return $message;
}

/** Heal someone in the fight with an item. act_in_fight() has checked the turn and locked the character. */
function use_item_in_fight(array $campaign, array $actor, array $target, int $itemId, array $post): string
{
    if (!$actor['is_character']) {
        throw new InvalidArgumentException('Creatures don’t carry items. Use Heal instead.');
    }
    $typed = read_dice($post, 'amount', 'what your dice show');
    [$name, $amount] = use_up_item($actor['id'], $itemId, $typed);
    apply_hit_points($target, 'heal', $amount);
    $message = item_message($actor['name'], $target['name'], $name, $amount, $typed);
    add_campaign_log($campaign['id'], $campaign['user_id'], $message, $target['hidden']);
    return $message;
}

/** Enough of a sheet for a creature to be a target. save_bonus is added to its saving throws separately. */
function creature_as_fighter(array $creature): array
{
    if ($creature['sheet'] !== null) {
        return fighter_sheet($creature);
    }
    $scores = array_fill_keys(array_map(fn($a) => "score_$a", array_keys(ABILITIES)), 10);
    return $creature + $scores + ['level' => 1, 'saves' => [], 'skills' => [], 'spell_ability' => null];
}

/** What happened, for the table log. Leaves out a creature's armor class, which players don't get to see. */
function act_message(array $event, string $actor, string $target, ?array $after): string
{
    $roll = $event['roll'];
    $total = $roll === null ? 0 : $roll['natural_roll'] + $roll['modifier'];
    if ($event['type'] === 'attack') {
        $message = "$actor attacks $target with {$event['label']}: $total ({$roll['natural_roll']}" . ($roll['modifier'] ? ' ' . signed($roll['modifier']) : '') . '), '
            . strtolower(outcome_label('attack', (bool) $roll['outcome'], $roll['natural_roll']));
    } else {
        $message = "$actor casts {$event['label']}" . ($actor === $target ? '' : " on $target");
        if ($roll !== null) {
            $message .= ": $target " . ($roll['outcome'] ? 'makes' : 'fails') . " the DC {$roll['target']} " . ABILITIES[$roll['ability']] . " save with $total";
        }
    }
    if ($event['amount'] !== null) {
        $message .= ($event['type'] === 'spell' && $roll === null ? ': ' : ', ') . ($event['effect'] === 'heal' ? "heals {$event['amount']}" : "{$event['amount']} damage");
    }
    $message .= '.';
    if ($after !== null && $event['effect'] === 'damage' && $after['current_hp'] === 0) {
        $message .= " $target is down.";
    }
    if ($event['slot'] !== null) {
        $message .= " Used a level {$event['slot']} slot.";
    }
    return $message . ($event['by_hand'] ? ' Typed in: ' . implode(', ', $event['by_hand']) . '.' : '');
}

function move_turn(array $campaign, string $action, array $post): string
{
    require_turn($campaign, $post);
    [$turn, $round] = step_turn(fight_order($campaign['fighters']), $campaign['turn'], $campaign['round'], $action === 'next' ? 1 : -1, fallen_creatures($campaign));
    $message = set_turn($campaign, $turn, $round);
    return $campaign['gm_mode'] ? $message : 'Turn ended.'; // the next one may be hidden from players
}

/** Creatures at 0 hit points lose their turn. Characters keep theirs, for death saves. */
function fallen_creatures(array $campaign): array
{
    return array_keys(array_filter($campaign['fighters'], fn($f) => !$f['is_character'] && $f['current_hp'] === 0));
}

/** End the fight, and give the characters who survived it their rewards. */
function finish_fight(array $campaign, array $post): string
{
    if ($campaign['round'] === 0) { // another GM just did, so don't reward anyone twice
        throw new InvalidArgumentException('The fight is already over.');
    }
    $ticked = is_array($post['survivor'] ?? null) ? $post['survivor'] : [];
    $survivors = array_intersect_key(fight_survivors($campaign['fighters']), $ticked);
    $rewards = [...reward_experience($survivors, $post), ...reward_coins($survivors, $post), ...reward_items($survivors, $post)];
    $message = end_fight($campaign);
    foreach ($rewards as $reward) {
        add_campaign_log($campaign['id'], null, $reward);
    }
    return implode(' ', [$message, ...$rewards]);
}

/** Give out experience. Returns what to say about it. */
function reward_experience(array $survivors, array $post): array
{
    $xp = input('xp', $post) === '' ? 0 : play_number($post, 'xp', 'the experience', 0, NUMBER_FIELDS['xp'][2]);
    if ($xp === 0) {
        return [];
    }
    if (!$survivors) {
        throw new InvalidArgumentException('Tick who gets the experience.');
    }
    $share = input('xp_for', $post) === 'each' ? $xp : intdiv($xp, count($survivors));
    if ($share === 0) {
        throw new InvalidArgumentException('That isn’t enough experience to split between everyone.');
    }
    foreach ($survivors as $f) {
        query('UPDATE characters SET xp = LEAST(xp + ?, ?) WHERE id = ?', [$share, NUMBER_FIELDS['xp'][2], $f['id']]);
    }
    return [join_names(array_column($survivors, 'name')) . (count($survivors) > 1 ? ' each gain ' : ' gains ') . number_format($share) . ' XP.'];
}

/** Give out coins. Returns what to say about it. */
function reward_coins(array $survivors, array $post): array
{
    $given = [];
    foreach (COINS as $coin => $label) {
        $amount = input($coin, $post) === '' ? 0 : play_number($post, $coin, 'the ' . strtolower($label), 0, MAX_COINS);
        if ($amount === 0) {
            continue;
        }
        if (!$survivors) {
            throw new InvalidArgumentException('Tick who gets the coins.');
        }
        $shares = input('coins_for', $post) === 'each' ? array_fill(0, count($survivors), $amount) : split_coins($amount, count($survivors));
        foreach (array_combine(array_keys($survivors), $shares) as $key => $share) {
            if ($share > 0) {
                // $coin is one of COINS, never from the request.
                query("UPDATE characters SET $coin = LEAST($coin + ?, ?) WHERE id = ?", [$share, MAX_COINS, $survivors[$key]['id']]);
                $given[$key][] = number_format($share) . ' ' . strtolower($label);
            }
        }
    }
    return array_map(fn($key) => "{$survivors[$key]['name']} gets " . join_names($given[$key]) . '.', array_keys($given));
}

/** Items typed into a form, without the rows left blank. 'for' says who gets each, if the form asks. */
function read_reward_items(array $post): array
{
    $items = [];
    foreach (is_array($post['items'] ?? null) ? array_slice($post['items'], 0, REWARD_ITEMS) : [] as $row) {
        if (!is_array($row) || (input('name', $row) === '' && input('notes', $row) === '')) {
            continue;
        }
        $name = campaign_text($row, 'name', 'The item’s name', 80, true);
        $items[] = [
            'name'     => $name,
            'quantity' => input('quantity', $row) === '' ? 1 : play_number($row, 'quantity', "the quantity of “{$name}”", 1, 65535),
            'healing'  => read_dice($row, 'healing', "the healing for “{$name}”"),
            'notes'    => campaign_text($row, 'notes', "The note for “{$name}”", 255),
            'for'      => input('for', $row),
        ];
    }
    return $items;
}

/** Give out items, each to one survivor or to all of them. Returns what to say about it. */
function reward_items(array $survivors, array $post): array
{
    $given = [];
    foreach (read_reward_items($post) as ['name' => $name, 'quantity' => $quantity, 'healing' => $healing, 'notes' => $notes, 'for' => $for]) {
        $receivers = $for === 'all' ? $survivors : array_intersect_key($survivors, [$for => true]);
        if (!$receivers) {
            throw new InvalidArgumentException("Choose a ticked survivor to get “{$name}”.");
        }
        foreach ($receivers as $key => $f) {
            give_item($f, $name, $quantity, $healing, $notes);
            $given[$key][] = $name . ($quantity > 1 ? " ×$quantity" : '');
        }
    }
    return array_map(fn($key) => "{$survivors[$key]['name']} receives " . join_names($given[$key]) . '.', array_keys($given));
}

/** Add an item to a character, on top of any they have of the same kind. */
function give_item(array $f, string $name, int $quantity, string $healing, string $notes): void
{
    // Locked, because the player may be saving the same sheet.
    query('SELECT id FROM characters WHERE id = ? FOR UPDATE', [$f['id']])->fetch();
    $items = query('SELECT id, name, quantity, healing, notes FROM items WHERE character_id = ? ORDER BY id FOR UPDATE', [$f['id']])->fetchAll();
    foreach ($items as $item) {
        // The same thing can have its healing dice filled in on only one side.
        $sameHealing = $item['healing'] === $healing || $item['healing'] === '' || $healing === '';
        if (mb_strtolower($item['name']) === mb_strtolower($name) && $item['notes'] === $notes && $sameHealing && $item['quantity'] + $quantity <= 65535) {
            query('UPDATE items SET quantity = quantity + ?, healing = ? WHERE id = ?', [$quantity, $item['healing'] ?: $healing, $item['id']]);
            return;
        }
    }
    if (count($items) >= MAX_ROWS) {
        throw new InvalidArgumentException("{$f['name']} can’t carry any more kinds of items.");
    }
    query('INSERT INTO items (character_id, name, quantity, healing, notes) VALUES (?, ?, ?, ?, ?)', [$f['id'], $name, $quantity, $healing, $notes]);
}

function join_names(array $names): string
{
    $last = array_pop($names);
    return $names ? implode(', ', $names) . " and $last" : (string) $last;
}

function end_fight(array $campaign): string
{
    query("UPDATE campaigns SET turn = '', round = 0 WHERE id = ?", [$campaign['id']]);
    query('UPDATE characters SET initiative = NULL WHERE campaign_id = ?', [$campaign['id']]);
    query('UPDATE campaign_creatures SET initiative = NULL WHERE campaign_id = ?', [$campaign['id']]);
    if ($campaign['round'] > 0) {
        add_campaign_log($campaign['id'], null, 'The fight is over.');
    }
    return 'The fight is over.';
}

function set_initiative(array $campaign, array $post): string
{
    $f = posted_fighter($campaign, $post);
    if ($campaign['round'] === 0) {
        throw new InvalidArgumentException('No fight is on.');
    }
    $initiative = read_initiative($post, 'initiative', $f);
    update_fighter($f, ['initiative' => $initiative]);
    return "{$f['name']} is at initiative $initiative.";
}

function sit_out(array $campaign, array $post): string
{
    $f = posted_fighter($campaign, $post);
    take_out_of_fight($campaign, [$f['key']]);
    update_fighter($f, ['initiative' => null]);
    return "{$f['name']} is out of the fight.";
}

/** Before anyone leaves the order: if it's their turn, it passes on. With nobody left, the fight ends. */
function take_out_of_fight(array $campaign, array $keys): void
{
    if ($campaign['round'] === 0) {
        return;
    }
    $order = fight_order($campaign['fighters']);
    if (array_diff($order, $keys) === []) {
        end_fight($campaign);
    } elseif (in_array($campaign['turn'], $keys, true)) {
        // Fallen creatures are skipped too, unless only they would be left.
        $skip = array_merge($keys, fallen_creatures($campaign));
        [$turn, $round] = step_turn($order, $campaign['turn'], $campaign['round'], 1, array_diff($order, $skip) ? $skip : $keys);
        set_turn($campaign, $turn, $round);
    }
}

// Creatures

function read_creature(array $post): array
{
    return [
        'name'             => campaign_text($post, 'name', 'The creature’s name', 70, true),
        'armor_class'      => play_number($post, 'armor_class', 'the armor class', 0, 99),
        'initiative_bonus' => input('initiative_bonus', $post) === '' ? 0 : play_number($post, 'initiative_bonus', 'the initiative bonus', -20, 20),
        'save_bonus'       => input('save_bonus', $post) === '' ? 0 : play_number($post, 'save_bonus', 'the saving throw bonus', -20, 20),
        'notes'            => campaign_text($post, 'notes', 'The creature’s notes', 500),
    ];
}

function add_creatures(array $campaign, array $post): string
{
    $creature = read_creature($post);
    $count = input('count', $post) === '' ? 1 : play_number($post, 'count', 'how many', 1, 20);
    $dice = read_dice($post, 'hp', 'the hit points');
    if ($dice === '') {
        throw new InvalidArgumentException('Enter the hit points, such as 7 or 2d6.');
    }
    return insert_creatures($campaign, $creature, $count, $dice, isset($post['hidden']));
}

/** Add copies of one of this user's own creatures, each with the sheet as it is now. */
function use_creature(array $campaign, array $post): string
{
    $c = find_character($campaign['user_id'], (int) input('creature', $post));
    if ($c === null || !$c['is_creature']) {
        throw new InvalidArgumentException('Choose one of your creatures.');
    }
    $count = input('count', $post) === '' ? 1 : play_number($post, 'count', 'how many', 1, 20);
    // Coins, loot and what belongs to the list itself aren't needed to play it.
    $sheet = array_diff_key($c, COINS, array_flip(['id', 'user_id', 'campaign_id', 'is_gm', 'initiative', 'map_id', 'map_x', 'map_y', 'items', 'created_at', 'updated_at']));
    return insert_creatures($campaign, [
        'name' => mb_substr($c['name'], 0, 70), 'armor_class' => $c['armor_class'], 'initiative_bonus' => derived_stats($c)['initiative'],
        'save_bonus' => 0, 'notes' => '', 'portrait' => $c['portrait'], 'sheet' => to_json($sheet),
    ], $count, read_dice($post, 'hp', 'the hit points') ?: (string) $c['max_hp'], isset($post['hidden']));
}

/** Give a creature its hit points and spell slots back. */
function rest_creature(array $campaign, array $post): string
{
    $f = posted_creature($campaign, $post);
    $values = ['current_hp' => $f['max_hp'], 'temp_hp' => 0];
    if ($f['sheet'] !== null) {
        $sheet = from_json($f['sheet']);
        $values['sheet'] = to_json(['slots' => array_map(fn($slot) => ['used' => 0] + $slot, $sheet['slots'])] + $sheet);
    }
    update_fighter($f, $values);
    return "{$f['name']} is fully rested.";
}

/** Add creatures with these columns. Each one rolls its own hit points, and gets a number if the name is taken. */
function insert_creatures(array $campaign, array $creature, int $count, string $dice, bool $hidden): string
{
    if (count($campaign['creatures']) + $count > MAX_CREATURES) {
        throw new InvalidArgumentException('A campaign can have ' . MAX_CREATURES . ' creatures at a time. Remove some first.');
    }
    $taken = array_column($campaign['creatures'], 'name');
    $number = 0;
    for ($i = 0; $i < $count; $i++) {
        $name = $creature['name'];
        if ($count > 1 || in_array($name, $taken, true)) {
            do {
                $name = $creature['name'] . ' ' . ++$number;
            } while (in_array($name, $taken, true));
        }
        $hp = max(1, min(9999, roll_dice($dice, false)));
        $values = ['campaign_id' => $campaign['id'], 'name' => $name, 'max_hp' => $hp, 'current_hp' => $hp, 'hidden' => (int) $hidden] + $creature;
        // Column names come from the functions above, never from the request.
        query('INSERT INTO campaign_creatures SET ' . implode(', ', array_map(fn($column) => "$column = ?", array_keys($values))), array_values($values));
    }
    return $count === 1 ? "Added $name." : "Added $count creatures.";
}

function posted_creature(array $campaign, array $post): array
{
    $f = posted_fighter($campaign, $post);
    return $f['is_character'] ? throw new InvalidArgumentException('That is a player’s character.') : $f;
}

function save_creature(array $campaign, array $post): string
{
    $f = posted_creature($campaign, $post);
    $values = read_creature($post);
    $values['max_hp'] = play_number($post, 'max_hp', 'the maximum hit points', 1, 9999);
    $values['current_hp'] = hp_after_max_change($f['current_hp'], $f['max_hp'], $values['max_hp']);
    update_fighter($f, $values);
    return "{$values['name']} saved.";
}

function show_creature(array $campaign, bool $show, array $post): string
{
    $f = posted_creature($campaign, $post);
    update_fighter($f, ['hidden' => (int) !$show]);
    if ($show && $f['hidden_by_gm'] && !$f['fogged'] && ($f['map_id'] === null || in_array($f['map_id'], $campaign['open_maps'], true))) {
        add_campaign_log($campaign['id'], null, "{$f['name']} appears.");
    }
    return $show ? "Players can see {$f['name']}." : "{$f['name']} is hidden from players.";
}

function remove_creature(array $campaign, array $post): string
{
    $f = posted_creature($campaign, $post);
    take_out_of_fight($campaign, [$f['key']]);
    query('DELETE FROM campaign_creatures WHERE id = ?', [$f['id']]);
    return "{$f['name']} removed.";
}

// The map

/** Add a map to the campaign. map.js has already shrunk big pictures. */
function save_map(array $campaign, array $post, array $files): string
{
    if (count($campaign['maps']) >= MAX_MAPS) {
        throw new InvalidArgumentException('A campaign can have ' . MAX_MAPS . ' maps. Remove one first.');
    }
    $name = campaign_text($post, 'name', 'The map’s name', 60);
    $size = input('size', $post) === '' ? DEFAULT_TOKEN_SIZE : read_token_size($post);
    $file = $files['picture'] ?? null;
    $status = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($status === UPLOAD_ERR_NO_FILE) {
        throw new InvalidArgumentException('Choose a picture for the map.');
    }
    if ($status !== UPLOAD_ERR_OK || $file['size'] > MAX_MAP_BYTES) {
        throw new InvalidArgumentException('The map didn’t upload. Pictures can be up to ' . intdiv(MAX_MAP_BYTES, 1000000) . ' MB. Bigger ones are shrunk for you when JavaScript is on.');
    }
    $image = file_get_contents($file['tmp_name']);
    $info = @getimagesizefromstring($image);
    if ($info && $info['mime'] === 'image/jpeg') {
        $image = upright_map($image, $info['mime']);
        $info = getimagesizefromstring($image);
    }
    if (!$info || !in_array($info['mime'], UPLOAD_TYPES, true)) {
        throw new InvalidArgumentException('Choose a JPEG, PNG or WebP picture.');
    }
    if (min($info[0], $info[1]) < 100 || max($info[0], $info[1]) > MAX_MAP_SIDE) {
        throw new InvalidArgumentException('Map pictures are 100 to ' . MAX_MAP_SIDE . ' pixels on each side.');
    }
    $fog = isset($post['fog']);
    if ($fog) {
        require_fog($info['mime']);
    }
    query(
        'INSERT INTO campaign_maps (campaign_id, name, mime_type, image, width, height, icon_size, fog) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$campaign['id'], $name, $info['mime'], $image, $info[0], $info[1], $size, (int) $fog]
    );
    if ($campaign['maps']) {
        return 'The map is added. Players see it once their character is on it. Connect it with stairs, a door or a portal.';
    }
    return $fog ? 'The map is up, covered in fog. Uncover where the party starts.' : 'The map is up. Everyone can place their icons.';
}

function remove_map(array $campaign): string
{
    $map = $campaign['map'] ?? throw new InvalidArgumentException('That map is gone already.');
    query('DELETE FROM campaign_maps WHERE id = ?', [$map['id']]);
    foreach (['characters', 'campaign_creatures', 'campaign_objects'] as $table) {
        query("UPDATE $table SET map_id = NULL, map_x = NULL, map_y = NULL WHERE campaign_id = ? AND map_id = ?", [$campaign['id'], $map['id']]);
    }
    return "{$map['name']} is gone.";
}

// Fog of war. See fog.php.

function require_fog(string $type): void
{
    if (!can_fog($type)) {
        throw new InvalidArgumentException('Fog needs PHP’s gd extension with support for this kind of picture. Ask whoever runs this server to turn it on.');
    }
}

/** Turning it off keeps what was explored, for when it's turned on again. */
function set_fog(array $campaign, bool $on): string
{
    if ($campaign['map'] === null) {
        throw new InvalidArgumentException('There’s no map.');
    }
    if ($on) {
        require_fog($campaign['map']['mime_type']);
    }
    query('UPDATE campaign_maps SET fog = ? WHERE id = ?', [(int) $on, $campaign['map']['id']]);
    return $on ? 'Fog is on. Players only see what you uncover.' : 'Fog is off. Players see the whole map.';
}

/** Cover or uncover part of the map, or all of it. */
function change_fog(array $campaign, string $action, array $post): string
{
    $map = $campaign['map'];
    if ($map === null || !$map['fog']) {
        throw new InvalidArgumentException('The map has changed. Try again on the new one.');
    }
    $cells = fog_cells($map);
    $all = range(0, strlen($cells) - 1);
    [$changed, $to, $message] = match ($action) {
        'fog_clear' => [$all, '1', 'The whole map is uncovered.'],
        'fog_cover' => [$all, '0', 'The whole map is covered.'],
        'fog_party' => [cells_around_party($campaign, $post), '1', 'Uncovered around the party.'],
        'fog_paint' => [
            array_filter(array_map('intval', explode(',', input('cells', $post))), fn($cell) => isset($cells[$cell]) && $cell >= 0),
            input('to', $post) === 'cover' ? '0' : '1',
            '', // it shows on the map already
        ],
    };
    set_fog_cells($map, $changed, $to);
    return $message;
}

/** $to is '1' to uncover these cells, or '0' to cover them. */
function set_fog_cells(array $map, array $changed, string $to): void
{
    $cells = fog_cells($map);
    foreach ($changed as $cell) {
        $cells[$cell] = $to;
    }
    query('UPDATE campaign_maps SET explored = ?, fogged_image = NULL WHERE id = ?', [$cells, $map['id']]);
}

function cells_around_party(array $campaign, array $post): array
{
    $radius = (int) input('brush', $post);
    if (!isset(FOG_BRUSHES[$radius])) {
        throw new InvalidArgumentException('Choose a small, medium or large brush.');
    }
    $placed = array_filter($campaign['characters'], fn($c) => $c['map_id'] === $campaign['map']['id']);
    if (!$placed) {
        throw new InvalidArgumentException('No characters are on this map yet.');
    }
    return array_merge(...array_values(array_map(fn($c) => cells_around($campaign['map'], $c['map_x'], $c['map_y'], $radius), $placed)));
}

function move_icon(array $campaign, array $post): string
{
    $f = posted_piece($campaign, $post);
    if (!can_move($campaign, $f)) {
        throw new InvalidArgumentException($f['mine'] ? "You can move {$f['name']} on their turn." : 'You can only move your own characters.');
    }
    if ($campaign['map'] === null) { // the positions belong to a map that's gone
        throw new InvalidArgumentException('The map has changed. Try again on the new one.');
    }
    if (!$campaign['gm_mode'] && !in_array($campaign['map']['id'], $f['map_id'] === null ? $campaign['my_maps'] : [$f['map_id']], true)) {
        throw new InvalidArgumentException("{$f['name']} isn’t on that map.");
    }
    update_fighter($f, [
        'map_id' => $campaign['map']['id'],
        'map_x' => play_number($post, 'x', 'the place across', 0, MAP_UNITS),
        'map_y' => play_number($post, 'y', 'the place down', 0, MAP_UNITS),
    ]);
    return $f['map_id'] !== $campaign['map']['id'] ? "{$f['name']} is on the map." : "{$f['name']} moved.";
}

function take_off_map(array $campaign, array $post): string
{
    $f = posted_piece($campaign, $post);
    update_fighter($f, ['map_id' => null, 'map_x' => null, 'map_y' => null]);
    return "{$f['name']} is off the map.";
}

function read_token_size(array $post): int
{
    $size = (int) input('size', $post);
    return isset(TOKEN_SIZES[$size]) ? $size : throw new InvalidArgumentException('Choose small, medium or large tokens.');
}

function set_icon_size(array $campaign, array $post): string
{
    $size = read_token_size($post);
    if ($campaign['map'] === null) {
        throw new InvalidArgumentException('That map is gone.');
    }
    query('UPDATE campaign_maps SET icon_size = ? WHERE id = ?', [$size, $campaign['map']['id']]);
    return 'Tokens on this map are ' . strtolower(TOKEN_SIZES[$size]) . ' now.';
}

/** Handle a form sent to campaign.php or gm.php, then send the browser on. live.js sends most of them in the background. */
function handle_campaign_form(int $userId, int $id, string $page): never
{
    require_valid_post();
    $action = input('do');
    $back = "$page?id=$id" . (input('map', $_GET) === '' ? '' : '&map=' . (int) input('map', $_GET));
    try {
        $message = campaign_action($userId, $id, $_POST, $_FILES);
    } catch (InvalidArgumentException $e) {
        if (wants_json()) {
            send_json(['error' => $e->getMessage()], 422);
        }
        flash($e->getMessage());
        redirect($back);
    }
    if ($message === null) {
        campaign_missing();
    }
    if ($action === 'next' && $page === 'campaign.php') {
        $message = 'Turn ended.'; // a GM looking at the player page may be sharing their screen
    }
    $newMap = $action === 'map' ? (int) query('SELECT MAX(id) FROM campaign_maps WHERE campaign_id = ?', [$id])->fetchColumn() : null; // show it next
    if (wants_json()) {
        $editsText = in_array($action, ['scene', 'gm_notes'], true);
        send_json(['message' => $message] + ($editsText ? ['base' => md5(campaign_text($_POST, $action, '', MAX_TEXT))] : []) + ($newMap ? ['map' => $newMap] : []));
    }
    if ($message !== '') {
        flash($message);
    }
    redirect(in_array($action, ['decline', 'leave', 'delete'], true) ? 'campaigns.php' : ($newMap ? "$page?id=$id&map=$newMap" : $back));
}

function campaign_missing(): never
{
    fail(404, 'Campaign not found', 'It may have been deleted, or you aren’t in it.');
}
