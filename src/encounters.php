<?php
declare(strict_types=1);

// Encounters: two characters take turns until one of them drops to 0 hit points.
// One person can play both, or two people one each (see src/challenges.php).
// The two sides are numbered 0 and 1, in the order they were picked.

const ENCOUNTERS_PER_PAGE = 50;
const CHAT_SHOWN = 200;  // latest messages in an encounter's chat
const MAX_MESSAGE = 500; // characters
const SPELL_EFFECTS = [
    'half'    => 'Save for half damage',
    'negates' => 'Save for no damage',
    'damage'  => 'Damage, no save',
    'heal'    => 'Heals the caster',
    'none'    => 'No damage or healing',
];
const ADJUSTMENTS = ['damage' => 'Damage', 'heal' => 'Heal', 'temp' => 'Set temporary HP'];

function to_json(array $data): string
{
    return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
}

function from_json(string $json): array
{
    return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
}

/** Newest first. */
function list_encounters(int $userId, int $limit, int $offset): array
{
    $rows = query(
        'SELECT e.id, e.name_one, e.name_two, e.waiting_for, e.undo_by, UNIX_TIMESTAMP(e.created_at) AS started_at, v.state,
                IF(e.user_id = ?, b.username, a.username) AS other_player, e.opponent_id IS NOT NULL AS is_pvp
         FROM encounters e
         JOIN users a ON a.id = e.user_id
         LEFT JOIN users b ON b.id = e.opponent_id
         JOIN encounter_events v ON v.id = (SELECT MAX(id) FROM encounter_events WHERE encounter_id = e.id)
         WHERE (e.user_id = ? AND e.user_hidden = 0) OR (e.opponent_id = ? AND e.opponent_hidden = 0)
         ORDER BY e.id DESC LIMIT ? OFFSET ?',
        [$userId, $userId, $userId, $limit, $offset]
    )->fetchAll();
    return array_map(fn($row) => ['state' => from_json($row['state'])] + $row, $rows);
}

/** Load an encounter with its events, newest first, or null if this user has no such encounter. */
function find_encounter(int $userId, int $id, bool $lock = false): ?array
{
    $row = query(
        'SELECT id, user_id, opponent_id, undo_by, undo_event, fighters FROM encounters
         WHERE id = ? AND (user_id = ? OR opponent_id = ?)' . ($lock ? ' FOR UPDATE' : ''),
        [$id, $userId, $userId]
    )->fetch();
    if (!$row) {
        return null;
    }
    $pvp = $row['opponent_id'] !== null;
    $playerIds = [(int) $row['user_id'], (int) ($row['opponent_id'] ?? $row['user_id'])];
    $events = query('SELECT id, event, state FROM encounter_events WHERE encounter_id = ? ORDER BY id DESC', [$id])->fetchAll();
    return [
        'id'         => (int) $row['id'],
        'player_ids' => $playerIds,
        'players'    => array_map(fn($player) => (string) query('SELECT username FROM users WHERE id = ?', [$player])->fetchColumn(), $playerIds),
        // Which side this user plays, or null if they play both.
        'mine'       => $pvp ? (int) ($playerIds[1] === $userId) : null,
        'fighters'   => from_json($row['fighters']),
        'state'      => from_json($events[0]['state']),
        'last_id'    => (int) $events[0]['id'],
        // The side that asked to undo the latest event. A request lapses when anything else happens.
        'undo_by'    => $row['undo_by'] !== null && $row['undo_event'] === (int) $events[0]['id'] ? (int) $row['undo_by'] : null,
        'events'     => array_map(fn($v) => from_json($v['event']), $events),
    ];
}

/** One of a user's characters, ready to fight. */
function find_fighter(int $userId, string $characterId, bool $rested): array
{
    $c = find_character($userId, (int) $characterId);
    if ($c === null || $c['is_creature']) { // creatures fight in campaigns
        throw new InvalidArgumentException('Choose a character.');
    }
    if (!$rested && $c['current_hp'] === 0) {
        throw new InvalidArgumentException("{$c['name']} is at 0 hit points and needs healing before this fight can start.");
    }
    return $c;
}

/** Start an encounter between two of a user's own characters. Returns its id. */
function start_encounter(int $userId, array $post): int
{
    $rested = isset($post['rested']);
    $fighters = [find_fighter($userId, input('one', $post), $rested), find_fighter($userId, input('two', $post), $rested)];
    if ($fighters[0]['id'] === $fighters[1]['id']) {
        throw new InvalidArgumentException('Choose two different characters.');
    }
    return transaction(fn() => create_encounter($userId, null, $fighters, $rested, [input('d20_one', $post), input('d20_two', $post)]));
}

/** Roll initiative and save the encounter. Call inside a transaction. Returns its id. */
function create_encounter(int $userId, ?int $opponentId, array $fighters, bool $rested, array $d20s = ['', '']): int
{
    $sides = $rolls = $copies = [];
    foreach ($fighters as $i => $c) {
        $sides[] = starting_side($c, $rested);
        [, $natural, ] = read_d20(['d20' => $d20s[$i]]);
        $rolls[] = ['natural_roll' => $natural, 'modifier' => derived_stats($c)['initiative']];
        // The rest of the sheet isn't needed to fight.
        $copies[] = array_diff_key($c, LONG_FIELDS, COINS, ['items' => 0, 'user_id' => 0]);
    }
    $first = first_to_act($rolls, array_column($fighters, 'score_dex'));
    $state = ['round' => 1, 'turn' => $first, 'first' => $first, 'winner' => null, 'sides' => $sides];
    query(
        'INSERT INTO encounters (user_id, opponent_id, waiting_for, name_one, name_two, fighters) VALUES (?, ?, ?, ?, ?, ?)',
        [$userId, $opponentId, $opponentId === null ? null : [$userId, $opponentId][$first], $fighters[0]['name'], $fighters[1]['name'], to_json($copies)]
    );
    $id = (int) db()->lastInsertId();
    add_encounter_event($id, ['type' => 'start', 'actor' => $first, 'initiative' => $rolls], $state);
    return $id;
}

function add_encounter_event(int $encounterId, array $event, array $state): void
{
    query('INSERT INTO encounter_events (encounter_id, event, state) VALUES (?, ?, ?)', [$encounterId, to_json($event), to_json($state)]);
}

/** The parts of a character that change during a fight. */
function starting_side(array $c, bool $rested): array
{
    return [
        'current_hp' => $rested ? $c['max_hp'] : $c['current_hp'],
        'max_hp'     => $c['max_hp'],
        'temp_hp'    => $rested ? 0 : $c['temp_hp'],
        'slots'      => array_map(fn($slot) => $rested ? ['used' => 0] + $slot : $slot, $c['slots']),
    ];
}

/** Highest initiative goes first. Ties go to the higher Dexterity, then to chance. */
function first_to_act(array $rolls, array $dexterity): int
{
    $rank = fn(int $i): array => [$rolls[$i]['natural_roll'] + $rolls[$i]['modifier'], $dexterity[$i]];
    return match ($rank(0) <=> $rank(1)) {
        1  => 0,
        -1 => 1,
        0  => random_int(0, 1),
    };
}

/** Do one thing in an encounter. Returns a message, or null if this user has no such encounter. */
function encounter_action(int $userId, int $id, array $post): ?string
{
    return transaction(function () use ($userId, $id, $post): ?string {
        $encounter = find_encounter($userId, $id, true);
        if ($encounter === null) {
            return null;
        }
        // Catches double clicks, the Back button and a second tab.
        if ((int) input('after', $post) !== $encounter['last_id']) {
            throw new InvalidArgumentException('The encounter had already moved on, so nothing was done. This is how it stands now.');
        }
        $action = input('do', $post);
        $mine = $encounter['mine'];
        if (str_starts_with($action, 'undo')) {
            return undo_action($encounter, $action);
        }

        $state = $encounter['state'];
        if ($state['winner'] !== null) {
            throw new InvalidArgumentException('This encounter is over. Undo the last action to carry on.');
        }
        if ($mine !== null && $mine !== $state['turn'] && !in_array($action, ['adjust', 'forfeit'], true)) {
            throw new InvalidArgumentException("It’s {$encounter['fighters'][$state['turn']]['name']}’s turn.");
        }
        if ($mine !== null && $action === 'spell') {
            unset($post['d20']); // the save is the other player's roll, so the caster can't type it in
        }
        [$event, $state] = match ($action) {
            'attack'  => encounter_attack($encounter['fighters'], $state, $post),
            'spell'   => encounter_spell($encounter['fighters'], $state, $post),
            'adjust'  => encounter_adjust($mine ?? $state['turn'], $state, $post),
            'turn'    => next_turn($state),
            'forfeit' => forfeit($mine ?? $state['turn'], $state),
            default   => throw new InvalidArgumentException('CharKeeper doesn’t know that action.'),
        };
        $state = settle_winner($state);
        $event['winner'] = $state['winner'];
        add_encounter_event($id, $event, $state);
        save_waiting($encounter, $state, null);
        return event_message($event, array_column($encounter['fighters'], 'name'));
    });
}

/** Undo the latest event. When two people play, one asks and the other has to agree. */
function undo_action(array $encounter, string $action): string
{
    if (count($encounter['events']) === 1) {
        throw new InvalidArgumentException('There is nothing to undo.');
    }
    $mine = $encounter['mine'];
    if ($mine !== null && $action === 'undo') {
        save_waiting($encounter, $encounter['state'], $mine);
        return "Asked {$encounter['players'][1 - $mine]} to agree to the undo.";
    }
    if ($mine !== null && $encounter['undo_by'] !== 1 - $mine) {
        throw new InvalidArgumentException('Nobody is asking for an undo now.');
    }
    if ($action === 'undo_refuse') {
        save_waiting($encounter, $encounter['state'], null);
        return 'The last action stands.';
    }
    query('DELETE FROM encounter_events WHERE id = ?', [$encounter['last_id']]);
    $before = query('SELECT state FROM encounter_events WHERE encounter_id = ? ORDER BY id DESC LIMIT 1', [$encounter['id']])->fetchColumn();
    save_waiting($encounter, from_json($before), null);
    return 'Undone.';
}

/** Note who has to act next, and who, if anyone, has asked for an undo. */
function save_waiting(array $encounter, array $state, ?int $undoBy): void
{
    $side = match (true) {
        $encounter['mine'] === null => null,
        $undoBy !== null            => 1 - $undoBy,
        $state['winner'] !== null   => null,
        default                     => $state['turn'],
    };
    query(
        'UPDATE encounters SET waiting_for = ?, undo_by = ?, undo_event = ? WHERE id = ?',
        [$side === null ? null : $encounter['player_ids'][$side], $undoBy, $undoBy === null ? null : $encounter['last_id'], $encounter['id']]
    );
}

/** Delete an encounter. When two people played, it goes once both have removed it. Returns a message. */
function remove_encounter(int $userId, int $id): ?string
{
    return transaction(function () use ($userId, $id): ?string {
        $encounter = find_encounter($userId, $id, true);
        if ($encounter === null) {
            return null;
        }
        if ($encounter['mine'] === null) {
            query('DELETE FROM encounters WHERE id = ?', [$id]);
            return 'Encounter deleted.';
        }
        if ($encounter['state']['winner'] === null) {
            throw new InvalidArgumentException('This encounter is still going. Forfeit first to leave it.');
        }
        query('UPDATE encounters SET ' . ['user_hidden', 'opponent_hidden'][$encounter['mine']] . ' = 1 WHERE id = ?', [$id]);
        query('DELETE FROM encounters WHERE id = ? AND user_hidden = 1 AND opponent_hidden = 1', [$id]);
        return 'Encounter removed from your list.';
    });
}

/** Where to load a fighter's portrait from. The other player's own picture is only served through the encounter. */
function fighter_portrait_url(array $encounter, int $side): ?string
{
    $key = $encounter['fighters'][$side]['portrait'] ?? ''; // encounters from before portraits have none
    if ($encounter['mine'] === null || $side === $encounter['mine'] || !str_starts_with($key, 'upload-')) {
        return portrait_url($key);
    }
    $picture = (int) substr($key, strlen('upload-'));
    $exists = query('SELECT 1 FROM portrait_uploads WHERE id = ? AND user_id = ?', [$picture, $encounter['player_ids'][$side]])->fetchColumn();
    return $exists ? "portrait.php?id=$picture&encounter={$encounter['id']}" : null;
}

/** The latest chat messages, oldest first. */
function list_messages(int $encounterId): array
{
    return array_reverse(query(
        'SELECT side, body, UNIX_TIMESTAMP(created_at) AS sent_at FROM encounter_messages WHERE encounter_id = ? ORDER BY id DESC LIMIT ?',
        [$encounterId, CHAT_SHOWN]
    )->fetchAll());
}

function send_message(array $encounter, array $post): void
{
    $body = input('message', $post);
    if ($encounter['mine'] === null) {
        throw new InvalidArgumentException('Chat is for encounters between two players.');
    }
    if ($body === '' || mb_strlen($body) > MAX_MESSAGE) {
        throw new InvalidArgumentException('Messages can be 1 to ' . MAX_MESSAGE . ' characters.');
    }
    query('INSERT INTO encounter_messages (encounter_id, side, body) VALUES (?, ?, ?)', [$encounter['id'], $encounter['mine'], $body]);
}

function forfeit(int $side, array $state): array
{
    $state['winner'] = 1 - $side;
    return [['type' => 'forfeit', 'actor' => $side], $state];
}

function next_turn(array $state): array
{
    $state['turn'] = 1 - $state['turn'];
    if ($state['turn'] === $state['first']) {
        $state['round']++;
    }
    return [['type' => 'turn', 'actor' => $state['turn'], 'round' => $state['round']], $state];
}

function settle_winner(array $state): array
{
    foreach ($state['sides'] as $i => $side) {
        if ($side['current_hp'] === 0) {
            $state['winner'] = 1 - $i;
        }
    }
    return $state;
}

function encounter_attack(array $fighters, array $state, array $post): array
{
    $me = $state['turn'];
    $c = $fighters[$me];
    $stats = derived_stats($c);
    $attack = own_attacks($c)[input('attack', $post)] ?? general_attacks($c)[input('attack', $post)]
        ?? throw new InvalidArgumentException('Choose an attack.');

    $typed = read_dice($post, 'damage', 'the damage');
    $extra = read_dice($post, 'extra_damage', 'the extra damage');
    if ($typed === '' && parse_dice($attack['damage']) === null) {
        throw new InvalidArgumentException("{$attack['name']} has no damage dice on the sheet. Type its damage, such as 1d8+3, in case it hits.");
    }

    [$mode, $natural, $dropped] = read_d20($post);
    $roll = [
        'kind' => 'attack', 'mode' => $mode, 'natural_roll' => $natural, 'dropped_roll' => $dropped,
        'modifier' => attack_bonus($attack, $stats) + read_extra_bonus($post),
        'target' => $fighters[1 - $me]['armor_class'],
    ];
    $hit = roll_outcome('attack', $natural, $natural + $roll['modifier'], $roll['target']);
    $roll['outcome'] = (int) $hit;

    // A spell costs its slot either way. A slot spent on a weapon, as for a smite, is only used on a hit.
    $chosen = read_slot($post);
    $slot = null;
    if (!empty($attack['is_spell'])) {
        [$state['sides'][$me], $slot] = spend_slot($state['sides'][$me], $attack['level'] ?? 0, $chosen);
    } elseif ($chosen !== null && $hit) {
        [$state['sides'][$me], $slot] = spend_slot($state['sides'][$me], 1, $chosen);
    }

    $damage = null;
    if ($hit) {
        $critical = is_critical($roll);
        $damage = $typed !== '' ? roll_dice($typed, $critical) : roll_dice($attack['damage'], $critical) + damage_bonus($attack, $stats);
        $damage = max(0, $damage + ($extra === '' ? 0 : roll_dice($extra, $critical)));
        $state['sides'][1 - $me] = take_damage($state['sides'][1 - $me], $damage);
    }
    return [[
        'type' => 'attack', 'actor' => $me, 'target' => 1 - $me, 'label' => $attack['name'], 'choice' => input('attack', $post),
        'roll' => $roll, 'slot' => $slot, 'effect' => 'damage', 'amount' => $damage,
        'by_hand' => by_hand($post, ['d20' => 'd20', 'extra' => 'extra to hit', 'damage' => 'damage', 'extra_damage' => 'extra damage']),
    ], $state];
}

/** Spells without an attack roll. */
function encounter_spell(array $fighters, array $state, array $post): array
{
    $me = $state['turn'];
    $c = $fighters[$me];
    $spell = other_spells($c)[input('spell', $post)] ?? throw new InvalidArgumentException('Choose a spell.');
    $effect = input('effect', $post);
    if (!isset(SPELL_EFFECTS[$effect])) {
        throw new InvalidArgumentException('Choose what the spell does.');
    }

    $amount = null;
    if ($effect !== 'none') {
        $dice = read_dice($post, 'amount', 'the amount');
        $amount = roll_dice($dice === '' ? $spell['damage'] : $dice, false);
        if ($amount === null) {
            throw new InvalidArgumentException("{$spell['name']} has no dice on the sheet. Type the amount, such as 8d6, or choose “" . SPELL_EFFECTS['none'] . '”.');
        }
        $amount = max(0, $amount);
    }

    $roll = null;
    if ($effect === 'half' || $effect === 'negates') {
        $ability = input('save', $post);
        if (!isset(ABILITIES[$ability])) {
            throw new InvalidArgumentException('Choose which saving throw the spell calls for.');
        }
        [$mode, $natural, $dropped] = read_d20($post);
        $roll = [
            'kind' => 'save', 'ability' => $ability, 'mode' => $mode, 'natural_roll' => $natural, 'dropped_roll' => $dropped,
            'modifier' => derived_stats($fighters[1 - $me])['saves'][$ability] + read_extra_bonus($post),
            'target' => derived_stats($c)['spell_dc'],
        ];
        $saved = roll_outcome('save', $natural, $natural + $roll['modifier'], $roll['target']);
        $roll['outcome'] = (int) $saved;
        if ($saved) {
            $amount = $effect === 'half' ? intdiv($amount, 2) : 0;
        }
    }

    [$state['sides'][$me], $slot] = spend_slot($state['sides'][$me], (int) $spell['level'], read_slot($post));
    if ($effect === 'heal') {
        $state['sides'][$me] = heal($state['sides'][$me], $amount);
    } elseif ($amount !== null) {
        $state['sides'][1 - $me] = take_damage($state['sides'][1 - $me], $amount);
    }
    return [[
        'type' => 'spell', 'actor' => $me, 'target' => $effect === 'heal' ? $me : 1 - $me, 'label' => $spell['name'], 'choice' => input('spell', $post),
        'choices' => ['effect' => $effect, 'save' => input('save', $post)],
        'roll' => $roll, 'slot' => $slot, 'effect' => $effect === 'heal' ? 'heal' : 'damage', 'amount' => $amount,
        'by_hand' => by_hand($post, ['extra' => 'extra to save', 'amount' => 'amount']),
    ], $state];
}

/** Anything the other actions don't cover: potions, class features, reactions, hazards. */
function encounter_adjust(int $actor, array $state, array $post): array
{
    $target = play_number($post, 'target', 'who it affects', 0, 1);
    $effect = input('effect', $post);
    $dice = read_dice($post, 'amount', 'the amount');
    if (!isset(ADJUSTMENTS[$effect]) || $dice === '') {
        throw new InvalidArgumentException('Enter an amount, such as 7 or 2d4+2.');
    }
    $label = input('label', $post);
    if (mb_strlen($label) > 80) {
        throw new InvalidArgumentException('Keep the description to 80 characters.');
    }
    $amount = max(0, roll_dice($dice, false));
    $side = $state['sides'][$target];
    $state['sides'][$target] = match ($effect) {
        'damage' => take_damage($side, $amount),
        'heal'   => heal($side, $amount),
        'temp'   => ['temp_hp' => $amount] + $side,
    };
    return [['type' => 'adjust', 'actor' => $actor, 'target' => $target, 'label' => $label, 'effect' => $effect, 'amount' => $amount], $state];
}

/** What the player typed in instead of leaving it to CharKeeper, so an opponent can see it. */
function by_hand(array $post, array $fields): array
{
    $typed = [];
    foreach ($fields as $key => $label) {
        if (input($key, $post) !== '') {
            $typed[] = "$label " . input($key, $post);
        }
    }
    return $typed;
}

/** Dice or a plain number from a form, such as "2d6+3" or "11". Blank stays blank. */
function read_dice(array $post, string $key, string $what): string
{
    $text = input($key, $post);
    if ($text !== '' && (mb_strlen($text) > 30 || parse_dice($text) === null)) {
        throw new InvalidArgumentException("Enter $what as a number or dice, such as 7 or 2d6+3.");
    }
    return $text;
}

function read_extra_bonus(array $post): int
{
    return input('extra', $post) === '' ? 0 : play_number($post, 'extra', 'the extra bonus', -50, 50);
}

function read_slot(array $post): ?int
{
    return input('slot', $post) === '' ? null : play_number($post, 'slot', 'a spell slot level', 1, 9);
}

/**
 * Use a slot for a spell of this level: the chosen one, or the lowest that will do.
 * Cantrips are free, and so are spells for a character with no slots on the sheet.
 * Returns [side, slot level used or null].
 */
function spend_slot(array $side, int $spellLevel, ?int $chosen): array
{
    if ($chosen === null && ($spellLevel === 0 || !$side['slots'])) {
        return [$side, null];
    }
    if ($chosen !== null && $chosen < $spellLevel) {
        throw new InvalidArgumentException("That spell needs a slot of level $spellLevel or higher.");
    }
    foreach ($side['slots'] as $level => $slot) {
        if ($slot['used'] < $slot['total'] && ($chosen === null ? $level >= $spellLevel : $level === $chosen)) {
            $side['slots'][$level]['used']++;
            return [$side, $level];
        }
    }
    throw new InvalidArgumentException($chosen === null ? "No spell slots of level $spellLevel or higher are left." : "No level $chosen slots are left.");
}

/** Spells that don't use an attack roll, by id. */
function other_spells(array $c): array
{
    return array_filter(array_column($c['spells'], null, 'id'), fn($spell) => !$spell['attack_roll']);
}

/** One event as a sentence or two. */
function event_message(array $event, array $names): string
{
    $target = isset($event['target']) ? $names[$event['target']] : '';
    $change = match ($event['effect'] ?? '') {
        'damage' => "$target takes {$event['amount']} damage.",
        'heal'   => "$target heals {$event['amount']}.",
        'temp'   => "$target has {$event['amount']} temporary hit points.",
        default  => '',
    };
    $message = match ($event['type']) {
        'turn'   => "Round {$event['round']}: {$names[$event['actor']]}’s turn.",
        'attack' => "{$event['label']}: " . strtolower(outcome_label('attack', (bool) $event['roll']['outcome'], $event['roll']['natural_roll'])) . '.'
            . ($event['amount'] === null ? '' : " $change"),
        'spell'  => "{$names[$event['actor']]} casts {$event['label']}."
            . ($event['roll'] ? " $target " . ($event['roll']['outcome'] ? 'saves.' : 'fails the save.') : '')
            . ($event['amount'] === null ? '' : " $change"),
        'adjust' => $change,
        'forfeit' => "{$names[$event['actor']]} forfeits.",
        'start'  => "{$names[$event['actor']]} goes first.",
    };
    return $message . (($event['winner'] ?? null) === null ? '' : " {$names[$event['winner']]} wins!");
}
