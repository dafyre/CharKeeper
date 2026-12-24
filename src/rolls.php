<?php
declare(strict_types=1);

// Recorded attack rolls and saving throws.

const RECENT_ROLLS = 8;    // shown on the sheet
const ROLLS_PER_PAGE = 50; // shown on the full history page
const ROLL_MODES = ['normal' => 'Normal', 'advantage' => 'Advantage', 'disadvantage' => 'Disadvantage'];

/** Newest first. */
function list_rolls(int $characterId, int $limit, int $offset = 0): array
{
    return query(
        'SELECT id, kind, label, mode, natural_roll, dropped_roll, modifier, target, outcome, damage_dice, damage_bonus, damage,
                UNIX_TIMESTAMP(created_at) AS rolled_at
         FROM rolls WHERE character_id = ? ORDER BY id DESC LIMIT ? OFFSET ?',
        [$characterId, $limit, $offset]
    )->fetchAll();
}

/** Record a d20 roll. Returns the character, which a death save can change, and a message. */
function record_roll(array $c, array $post): array
{
    $stats = derived_stats($c);
    [$kind, $which] = explode(':', input('what', $post), 2) + [1 => ''];
    $damageDice = '';
    $damageBonus = 0;

    if ($kind === 'attack') {
        $attack = array_column($c['attacks'], null, 'id')[$which] ?? general_attacks($c)[$which] ?? null;
        if ($attack === null) {
            throw new InvalidArgumentException('That attack has changed since this page opened. Reload the page and try again.');
        }
        $label = $attack['name'];
        $modifier = attack_bonus($attack, $stats);
        $damageDice = $attack['damage'];
        // A spell's damage doesn't normally include the ability modifier.
        $damageBonus = $which === 'spell' ? 0 : damage_bonus($attack, $stats);
    } elseif ($kind === 'save' && isset(ABILITIES[$which])) {
        $label = ABILITIES[$which] . ' save';
        $modifier = $stats['saves'][$which];
    } elseif ($kind === 'death') {
        if ($c['current_hp'] > 0) {
            throw new InvalidArgumentException('Death saves are only for characters at 0 hit points.');
        }
        $label = 'Death save';
        $modifier = 0;
    } else {
        throw new InvalidArgumentException('Choose an attack or saving throw.');
    }

    $mode = input('mode', $post);
    $mode = isset(ROLL_MODES[$mode]) ? $mode : 'normal';
    $modifier += input('extra', $post) === '' ? 0 : play_number($post, 'extra', 'the extra bonus', -50, 50);
    $target = $kind === 'death' ? 10 : (input('target', $post) === '' ? null : play_number($post, 'target', 'the target', 0, 99));

    $dropped = null;
    if (input('d20', $post) !== '') {
        $natural = play_number($post, 'd20', 'your d20 roll', 1, 20);
    } else {
        $natural = random_int(1, 20);
        if ($mode !== 'normal') {
            $other = random_int(1, 20);
            [$low, $high] = [min($natural, $other), max($natural, $other)];
            [$natural, $dropped] = $mode === 'advantage' ? [$high, $low] : [$low, $high];
        }
    }

    $outcome = roll_outcome($kind, $natural, $natural + $modifier, $target);
    query(
        'INSERT INTO rolls (character_id, kind, label, mode, natural_roll, dropped_roll, modifier, target, outcome, damage_dice, damage_bonus)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$c['id'], $kind, $label, $mode, $natural, $dropped, $modifier, $target, $outcome === null ? null : (int) $outcome, $damageDice, $damageBonus]
    );

    $message = "$label: " . ($natural + $modifier) . '.';
    if ($kind === 'death') {
        $c = apply_death_save($c, $natural, (bool) $outcome);
        $message = match (true) {
            $natural === 20 => 'Natural 20! Back up with 1 hit point.',
            $natural === 1  => 'Natural 1. That counts as two failures.',
            default         => $message . ($outcome ? ' That’s a success.' : ' That’s a failure.'),
        };
    }
    return [$c, $message];
}

/** Settle a recorded roll: hit or miss, damage, or remove it. Returns a message. */
function update_roll(int $characterId, string $action, bool $success, array $post): string
{
    $roll = query('SELECT * FROM rolls WHERE id = ? AND character_id = ?', [(int) input('roll_id', $post), $characterId])->fetch();
    if (!$roll) {
        throw new InvalidArgumentException('That roll has already been removed.');
    }
    if ($action === 'roll_remove') {
        query('DELETE FROM rolls WHERE id = ?', [$roll['id']]);
        return "Removed the {$roll['label']} roll.";
    }
    if ($action === 'roll_outcome') {
        query('UPDATE rolls SET outcome = ? WHERE id = ?', [(int) $success, $roll['id']]);
        return "{$roll['label']}: " . strtolower(outcome_label($roll['kind'], $success, (int) $roll['natural_roll'])) . '.';
    }

    if ($roll['kind'] !== 'attack') {
        throw new InvalidArgumentException('Only attacks have damage.');
    }
    if ($action === 'roll_damage') {
        $damage = roll_dice($roll['damage_dice'], is_critical($roll));
        if ($damage === null) {
            throw new InvalidArgumentException('CharKeeper can’t read this attack’s damage dice. Type the damage in instead.');
        }
        $damage = max(0, min(9999, $damage + $roll['damage_bonus']));
    } else {
        $damage = play_number($post, 'damage', 'the damage', 0, 9999);
    }
    query('UPDATE rolls SET damage = ?, outcome = 1 WHERE id = ?', [$damage, $roll['id']]);
    return "{$roll['label']}: $damage damage.";
}
