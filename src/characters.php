<?php
declare(strict_types=1);

const MAX_ROWS = 150;       // attacks, items or spells on one character
const MAX_TEXT = 15000;     // characters in a long text box

const INT_COLUMNS = [
    'id', 'user_id', 'level', 'xp', 'score_str', 'score_dex', 'score_con', 'score_int', 'score_wis', 'score_cha',
    'armor_class', 'speed', 'initiative_bonus', 'max_hp', 'current_hp', 'temp_hp', 'hit_die', 'hit_dice_used',
    'death_successes', 'death_failures', 'inspiration', 'cp', 'sp', 'ep', 'gp', 'pp',
];

// Fields on the edit form. Hit points, slots used, coins and so on change
// during play and are updated by play_action() instead.
const TEXT_FIELDS = ['name' => 80, 'species' => 60, 'class' => 60, 'subclass' => 60, 'background' => 60, 'alignment' => 30];
const LONG_FIELDS = ['features' => 'Features and traits', 'proficiencies' => 'Other proficiencies and languages', 'notes' => 'Notes'];
const MAX_CHALLENGE = 30; // a creature's challenge rating is kept as its level
const NUMBER_FIELDS = [
    'level'            => ['Level', 1, 20],
    'xp'               => ['Experience points', 0, 9999999],
    'score_str'        => ['Strength', 1, 30],
    'score_dex'        => ['Dexterity', 1, 30],
    'score_con'        => ['Constitution', 1, 30],
    'score_int'        => ['Intelligence', 1, 30],
    'score_wis'        => ['Wisdom', 1, 30],
    'score_cha'        => ['Charisma', 1, 30],
    'max_hp'           => ['Maximum hit points', 1, 9999],
    'armor_class'      => ['Armor class', 0, 99],
    'speed'            => ['Speed', 0, 999],
    'initiative_bonus' => ['Extra initiative bonus', -20, 20],
];

function blank_character(): array
{
    return [
        'name' => '', 'species' => '', 'class' => '', 'subclass' => '', 'background' => '', 'alignment' => '', 'portrait' => '',
        'is_creature' => 0, 'level' => 1, 'xp' => 0, 'score_str' => 10, 'score_dex' => 10, 'score_con' => 10, 'score_int' => 10,
        'score_wis' => 10, 'score_cha' => 10, 'max_hp' => 8, 'armor_class' => 10, 'speed' => 30,
        'initiative_bonus' => 0, 'hit_die' => 8, 'spell_ability' => null,
        'features' => '', 'proficiencies' => '', 'notes' => '',
        'saves' => [], 'skills' => [], 'attacks' => [], 'items' => [], 'spells' => [], 'slots' => [],
    ];
}

/** A user's own characters, without the copies that play in campaigns. */
function list_characters(int $userId): array
{
    return list_sheets($userId, false);
}

/** The creatures a user has made, for any campaign they run. */
function list_creatures(int $userId): array
{
    return list_sheets($userId, true);
}

function list_sheets(int $userId, bool $creatures): array
{
    return query(
        'SELECT id, name, portrait, species, class, subclass, level, current_hp, max_hp, temp_hp, armor_class
         FROM characters WHERE user_id = ? AND is_creature = ? AND campaign_id IS NULL ORDER BY name, id',
        [$userId, (int) $creatures]
    )->fetchAll();
}

/** Load one character with everything attached, or null if this user has no such character. */
function find_character(int $userId, int $id): ?array
{
    $c = query('SELECT * FROM characters WHERE id = ? AND user_id = ?', [$id, $userId])->fetch();
    if (!$c) {
        return null;
    }
    foreach (INT_COLUMNS as $column) {
        $c[$column] = (int) $c[$column];
    }
    $c['saves'] = query('SELECT ability FROM character_saves WHERE character_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN);
    $c['skills'] = query('SELECT skill, rank_value FROM character_skills WHERE character_id = ?', [$id])->fetchAll(PDO::FETCH_KEY_PAIR);
    $c['attacks'] = query('SELECT id, name, ability, proficient, bonus, damage, notes FROM attacks WHERE character_id = ? ORDER BY id', [$id])->fetchAll();
    $c['items'] = query('SELECT id, name, quantity, healing, notes FROM items WHERE character_id = ? ORDER BY id', [$id])->fetchAll();
    $c['spells'] = query('SELECT id, name, level, prepared, attack_roll, heals, damage, notes FROM spells WHERE character_id = ? ORDER BY level, name', [$id])->fetchAll();
    $c['slots'] = [];
    foreach (query('SELECT level, total, used FROM spell_slots WHERE character_id = ? ORDER BY level', [$id]) as $slot) {
        $c['slots'][(int) $slot['level']] = ['total' => (int) $slot['total'], 'used' => (int) $slot['used']];
    }
    return $c;
}

/** Parse a whole number, or add an error and return the fallback. */
function read_number(string $raw, string $label, int $min, int $max, int $fallback, array &$errors): int
{
    $value = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($value === false) {
        $errors[] = "$label must be a whole number from $min to $max.";
        return $fallback;
    }
    return $value;
}

function read_text(string $raw, string $label, int $max, array &$errors): string
{
    $raw = str_replace(["\r\n", "\r"], "\n", $raw);
    if (mb_strlen($raw) > $max) {
        $errors[] = "$label is too long. The limit is $max characters.";
    }
    return $raw;
}

/** Rows from a repeating part of the form. Rows without a name are skipped. */
function read_rows(array $post, string $key, string $label, array &$errors): array
{
    $rows = array_filter(
        is_array($post[$key] ?? null) ? $post[$key] : [],
        fn($row) => is_array($row) && input('name', $row) !== ''
    );
    if (count($rows) > MAX_ROWS) {
        $errors[] = "A character can have at most " . MAX_ROWS . " $label.";
    }
    return array_values($rows);
}

/** Turn the submitted form into character data. Returns [data, errors]. */
function read_character_form(array $post, bool $isCreature = false): array
{
    $c = ['is_creature' => (int) $isCreature] + blank_character();
    $errors = [];

    // PHP drops fields past max_input_vars without telling us. This one is last
    // on the form, so if it is missing, saving would lose data.
    if (!isset($post['form_complete'])) {
        $errors[] = 'The form was too big to arrive whole, so nothing was saved. Remove some rows, or raise max_input_vars in php.ini.';
    }

    foreach (TEXT_FIELDS as $field => $max) {
        $c[$field] = read_text(input($field, $post), ucfirst($field), $max, $errors);
    }
    if ($c['name'] === '') {
        $errors[] = $isCreature ? 'Give your creature a name.' : 'Give your character a name.';
    }
    $portrait = input('portrait', $post);
    $c['portrait'] = portrait_url($portrait) !== null ? $portrait : '';
    foreach (LONG_FIELDS as $field => $label) {
        $c[$field] = read_text(input($field, $post), $label, MAX_TEXT, $errors);
    }
    foreach (NUMBER_FIELDS as $field => [$label, $min, $max]) {
        if ($isCreature && $field === 'level') {
            [$label, $max] = ['Challenge rating', MAX_CHALLENGE];
        }
        $c[$field] = read_number(input($field, $post), $label, $min, $max, $c[$field], $errors);
    }
    $die = (int) input('hit_die', $post);
    $c['hit_die'] = in_array($die, HIT_DICE, true) ? $die : 8;
    $ability = input('spell_ability', $post);
    $c['spell_ability'] = isset(ABILITIES[$ability]) ? $ability : null;

    $saves = is_array($post['saves'] ?? null) ? $post['saves'] : [];
    $c['saves'] = array_values(array_filter(array_keys(ABILITIES), fn($a) => isset($saves[$a])));
    $skills = is_array($post['skills'] ?? null) ? $post['skills'] : [];
    foreach (SKILLS as $key => $_) {
        $rank = (int) input($key, $skills);
        if ($rank === 1 || $rank === 2) {
            $c['skills'][$key] = $rank;
        }
    }

    foreach (read_rows($post, 'attacks', 'attacks', $errors) as $row) {
        $name = read_text(input('name', $row), 'Attack name', 80, $errors);
        $ability = input('ability', $row);
        $c['attacks'][] = [
            'name'       => $name,
            'ability'    => isset(ABILITIES[$ability]) ? $ability : 'str',
            'proficient' => isset($row['proficient']) ? 1 : 0,
            'bonus'      => read_number(input('bonus', $row) ?: '0', "The bonus for “{$name}”", -20, 20, 0, $errors),
            'damage'     => read_text(input('damage', $row), "Damage for “{$name}”", 30, $errors),
            'notes'      => read_text(input('notes', $row), "The note for “{$name}”", 120, $errors),
        ];
    }
    foreach (read_rows($post, 'items', 'items', $errors) as $row) {
        $name = read_text(input('name', $row), 'Item name', 80, $errors);
        $healing = read_text(input('healing', $row), "Healing for “{$name}”", 30, $errors);
        if ($healing !== '' && parse_dice($healing) === null) {
            $errors[] = "Enter the healing for “{$name}” as a number or dice, such as 7 or 2d4+2.";
        }
        $c['items'][] = [
            'name'     => $name,
            'quantity' => read_number(input('quantity', $row), "The quantity of “{$name}”", 0, 65535, 1, $errors),
            'healing'  => $healing,
            'notes'    => read_text(input('notes', $row), "The note for “{$name}”", 255, $errors),
        ];
    }
    foreach (read_rows($post, 'spells', 'spells', $errors) as $row) {
        $name = read_text(input('name', $row), 'Spell name', 80, $errors);
        $c['spells'][] = [
            'name'     => $name,
            'level'    => read_number(input('level', $row), "The level of “{$name}”", 0, 9, 0, $errors),
            'prepared' => isset($row['prepared']) ? 1 : 0,
            'attack_roll' => isset($row['attack_roll']) && !isset($row['heals']) ? 1 : 0,
            'heals'    => isset($row['heals']) ? 1 : 0,
            'damage'   => read_text(input('damage', $row), "Damage or healing for “{$name}”", 30, $errors),
            'notes'    => read_text(input('notes', $row), "The note for “{$name}”", 255, $errors),
        ];
    }
    $slots = is_array($post['slots'] ?? null) ? $post['slots'] : [];
    for ($level = 1; $level <= 9; $level++) {
        $total = read_number(input((string) $level, $slots) ?: '0', "Level $level spell slots", 0, 9, 0, $errors);
        if ($total > 0) {
            $c['slots'][$level] = ['total' => $total, 'used' => 0];
        }
    }
    return [$c, $errors];
}

/** Changes whenever a character's experience or items do. A GM can add to both while the player has the edit form open. */
function rewards_hash(array $c): string
{
    // Without the ids, which change each time the sheet is saved.
    return md5(to_json([(int) $c['xp'], array_map(fn($item) => array_diff_key($item, ['id' => 0]), $c['items'])]));
}

/** Create a character, or update one when $id is given. Returns its id, or null if it isn't this user's. */
function save_character(int $userId, ?int $id, array $c): ?int
{
    return transaction(function () use ($userId, $id, $c): ?int {
        $values = [];
        foreach ([...array_keys(TEXT_FIELDS), ...array_keys(LONG_FIELDS), ...array_keys(NUMBER_FIELDS), 'portrait', 'hit_die', 'spell_ability'] as $field) {
            $values[$field] = $c[$field];
        }
        $used = [];

        if ($id === null) {
            $values['user_id'] = $userId;
            $values['is_creature'] = $c['is_creature'];
            $values['current_hp'] = $c['max_hp'];
        } else {
            $old = query(
                'SELECT current_hp, max_hp, hit_dice_used FROM characters WHERE id = ? AND user_id = ? FOR UPDATE',
                [$id, $userId]
            )->fetch();
            if (!$old) {
                return null;
            }
            $values['current_hp'] = hp_after_max_change((int) $old['current_hp'], (int) $old['max_hp'], $c['max_hp']);
            $values['hit_dice_used'] = min((int) $old['hit_dice_used'], $c['level']);
            $used = query('SELECT level, used FROM spell_slots WHERE character_id = ?', [$id])->fetchAll(PDO::FETCH_KEY_PAIR);
        }

        // Column names come from the constants above, never from the request.
        $assignments = implode(', ', array_map(fn($column) => "$column = ?", array_keys($values)));
        if ($id === null) {
            query("INSERT INTO characters SET $assignments", array_values($values));
            $id = (int) db()->lastInsertId();
        } else {
            query("UPDATE characters SET $assignments WHERE id = ?", [...array_values($values), $id]);
            foreach (['character_saves', 'character_skills', 'attacks', 'items', 'spells', 'spell_slots'] as $table) {
                query("DELETE FROM $table WHERE character_id = ?", [$id]);
            }
        }

        foreach ($c['saves'] as $ability) {
            query('INSERT INTO character_saves (character_id, ability) VALUES (?, ?)', [$id, $ability]);
        }
        foreach ($c['skills'] as $skill => $rank) {
            query('INSERT INTO character_skills (character_id, skill, rank_value) VALUES (?, ?, ?)', [$id, $skill, $rank]);
        }
        foreach ($c['attacks'] as $a) {
            query(
                'INSERT INTO attacks (character_id, name, ability, proficient, bonus, damage, notes) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$id, $a['name'], $a['ability'], $a['proficient'], $a['bonus'], $a['damage'], $a['notes']]
            );
        }
        foreach ($c['items'] as $item) {
            query('INSERT INTO items (character_id, name, quantity, healing, notes) VALUES (?, ?, ?, ?, ?)', [$id, $item['name'], $item['quantity'], $item['healing'], $item['notes']]);
        }
        foreach ($c['spells'] as $s) {
            query(
                'INSERT INTO spells (character_id, name, level, prepared, attack_roll, heals, damage, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$id, $s['name'], $s['level'], $s['prepared'], $s['attack_roll'], $s['heals'], $s['damage'], $s['notes']]
            );
        }
        foreach ($c['slots'] as $level => $slot) {
            query(
                'INSERT INTO spell_slots (character_id, level, total, used) VALUES (?, ?, ?, ?)',
                [$id, $level, $slot['total'], min($slot['total'], $used[$level] ?? 0)]
            );
        }
        return $id;
    });
}

function delete_character(int $userId, int $id): bool
{
    $campaignId = find_character($userId, $id)['campaign_id'] ?? null;
    if ($campaignId !== null) {
        return delete_campaign_character($userId, $campaignId, $id);
    }
    return query('DELETE FROM characters WHERE id = ? AND user_id = ?', [$id, $userId])->rowCount() > 0;
}

/**
 * Apply one thing that happens during play. Returns a message to show, or null
 * if the character isn't this user's. Throws InvalidArgumentException on bad input.
 */
function play_action(int $userId, int $id, array $post): ?string
{
    if (str_starts_with(input('do', $post), 'use:')) { // may heal someone else in the campaign too
        return use_item($userId, $id, (int) substr(input('do', $post), 4), $post);
    }
    $forLog = null; // a roll the rest of the campaign should see
    $message = transaction(function () use ($userId, $id, $post, &$forLog): ?string {
        query('SELECT id FROM characters WHERE id = ? AND user_id = ? FOR UPDATE', [$id, $userId]);
        $c = find_character($userId, $id);
        if ($c === null) {
            return null;
        }
        // Buttons that count up or down send values like "slot:1" and "slot:-1".
        [$action, $step] = explode(':', input('do', $post), 2) + [1 => '1'];
        $delta = $step === '-1' ? -1 : 1;
        $message = '';

        switch ($action) {
            case 'damage':
                $amount = play_number($post, 'amount', 'an amount', 1, 9999);
                $c = take_damage($c, $amount);
                $message = $c['current_hp'] === 0 ? "Took $amount damage and is down." : "Took $amount damage.";
                break;
            case 'heal':
                $amount = play_number($post, 'amount', 'an amount', 1, 9999);
                $c = heal($c, $amount);
                $message = "Healed $amount.";
                break;
            case 'temp':
                $c['temp_hp'] = play_number($post, 'amount', 'an amount', 0, 9999);
                $message = "Temporary hit points set to {$c['temp_hp']}.";
                break;
            case 'hit_die':
                if ($c['hit_dice_used'] >= $c['level']) {
                    throw new InvalidArgumentException('No hit dice left. A long rest brings them back.');
                }
                $roll = random_int(1, $c['hit_die']);
                $healed = max(1, $roll + ability_modifier($c['score_con']));
                $c['hit_dice_used']++;
                $c = heal($c, $healed);
                $message = "Rolled $roll on a d{$c['hit_die']} and healed $healed.";
                break;
            case 'restore_hit_die':
                $c['hit_dice_used'] = max(0, $c['hit_dice_used'] - 1);
                $message = 'One hit die restored.';
                break;
            case 'long_rest':
                $c = long_rest($c);
                query('UPDATE spell_slots SET used = 0 WHERE character_id = ?', [$id]);
                $message = 'Long rest finished. Hit points, hit dice and spell slots are back.';
                break;
            case 'death_success':
                $c['death_successes'] = max(0, min(3, $c['death_successes'] + $delta));
                $message = "Death saves: {$c['death_successes']} successes.";
                break;
            case 'death_failure':
                $c['death_failures'] = max(0, min(3, $c['death_failures'] + $delta));
                $message = "Death saves: {$c['death_failures']} failures.";
                break;
            case 'inspiration':
                $c['inspiration'] = $c['inspiration'] ? 0 : 1;
                $message = $c['inspiration'] ? 'Inspiration gained.' : 'Inspiration spent.';
                break;
            case 'slot':
                $level = play_number($post, 'level', 'a spell level', 1, 9);
                $slot = $c['slots'][$level] ?? throw new InvalidArgumentException('This character has no slots of that level.');
                $now = max(0, min($slot['total'], $slot['used'] + $delta));
                query('UPDATE spell_slots SET used = ? WHERE character_id = ? AND level = ?', [$now, $id, $level]);
                $message = ($delta > 0 ? 'Used' : 'Restored') . " a level $level slot.";
                break;
            case 'coins':
                foreach (COINS as $coin => $label) {
                    // 'was' is what the page showed. Only the difference counts, so coins a GM gave since aren't lost.
                    $typed = play_number($post, $coin, strtolower($label), 0, MAX_COINS);
                    $was = input("was_$coin", $post) === '' ? $c[$coin] : play_number($post, "was_$coin", strtolower($label), 0, MAX_COINS);
                    $c[$coin] = max(0, min(MAX_COINS, $c[$coin] + $typed - $was));
                }
                $message = 'Coins saved.';
                break;
            case 'roll':
                [$c, $message] = record_roll($c, $post);
                break;
            case 'roll_outcome':
            case 'roll_damage':
            case 'roll_damage_typed':
            case 'roll_remove':
                $message = update_roll($id, $action, $delta > 0, $post);
                break;
            default:
                throw new InvalidArgumentException('CharKeeper doesn’t know that action.');
        }

        $columns = ['current_hp', 'temp_hp', 'hit_dice_used', 'death_successes', 'death_failures', 'inspiration', ...array_keys(COINS)];
        $assignments = implode(', ', array_map(fn($column) => "$column = ?", $columns));
        query("UPDATE characters SET $assignments WHERE id = ?", [...array_map(fn($column) => $c[$column], $columns), $id]);
        if ($c['campaign_id'] !== null && in_array($action, ['roll', 'roll_damage', 'roll_damage_typed'], true)) {
            $forLog = [$c['campaign_id'], "{$c['name']}: $message"];
        }
        return $message;
    });
    if ($forLog !== null) {
        add_campaign_log($forLog[0], $userId, $forLog[1]);
    }
    return $message;
}

function play_number(array $post, string $key, string $what, int $min, int $max): int
{
    $value = filter_var(input($key, $post), FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($value === false) {
        throw new InvalidArgumentException("Enter $what as a whole number from $min to $max.");
    }
    return $value;
}
