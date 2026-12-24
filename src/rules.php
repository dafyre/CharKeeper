<?php
declare(strict_types=1);

// Fifth edition game rules: pure functions and tables, no database access.

const ABILITIES = [
    'str' => 'Strength',
    'dex' => 'Dexterity',
    'con' => 'Constitution',
    'int' => 'Intelligence',
    'wis' => 'Wisdom',
    'cha' => 'Charisma',
];

const SKILLS = [
    'acrobatics'      => ['Acrobatics', 'dex'],
    'animal_handling' => ['Animal Handling', 'wis'],
    'arcana'          => ['Arcana', 'int'],
    'athletics'       => ['Athletics', 'str'],
    'deception'       => ['Deception', 'cha'],
    'history'         => ['History', 'int'],
    'insight'         => ['Insight', 'wis'],
    'intimidation'    => ['Intimidation', 'cha'],
    'investigation'   => ['Investigation', 'int'],
    'medicine'        => ['Medicine', 'wis'],
    'nature'          => ['Nature', 'int'],
    'perception'      => ['Perception', 'wis'],
    'performance'     => ['Performance', 'cha'],
    'persuasion'      => ['Persuasion', 'cha'],
    'religion'        => ['Religion', 'int'],
    'sleight_of_hand' => ['Sleight of Hand', 'dex'],
    'stealth'         => ['Stealth', 'dex'],
    'survival'        => ['Survival', 'wis'],
];

const CLASSES = [
    'Artificer' => ['die' => 8,  'saves' => ['con', 'int'], 'spell' => 'int', 'slots' => 'half'],
    'Barbarian' => ['die' => 12, 'saves' => ['str', 'con'], 'spell' => null,  'slots' => null],
    'Bard'      => ['die' => 8,  'saves' => ['dex', 'cha'], 'spell' => 'cha', 'slots' => 'full'],
    'Cleric'    => ['die' => 8,  'saves' => ['wis', 'cha'], 'spell' => 'wis', 'slots' => 'full'],
    'Druid'     => ['die' => 8,  'saves' => ['int', 'wis'], 'spell' => 'wis', 'slots' => 'full'],
    'Fighter'   => ['die' => 10, 'saves' => ['str', 'con'], 'spell' => null,  'slots' => null],
    'Monk'      => ['die' => 8,  'saves' => ['str', 'dex'], 'spell' => null,  'slots' => null],
    'Paladin'   => ['die' => 10, 'saves' => ['wis', 'cha'], 'spell' => 'cha', 'slots' => 'half'],
    'Ranger'    => ['die' => 10, 'saves' => ['str', 'dex'], 'spell' => 'wis', 'slots' => 'half'],
    'Rogue'     => ['die' => 8,  'saves' => ['dex', 'int'], 'spell' => null,  'slots' => null],
    'Sorcerer'  => ['die' => 6,  'saves' => ['con', 'cha'], 'spell' => 'cha', 'slots' => 'full'],
    'Warlock'   => ['die' => 8,  'saves' => ['wis', 'cha'], 'spell' => 'cha', 'slots' => 'pact'],
    'Wizard'    => ['die' => 6,  'saves' => ['int', 'wis'], 'spell' => 'int', 'slots' => 'full'],
];

const SPECIES = ['Aasimar', 'Dragonborn', 'Dwarf', 'Elf', 'Gnome', 'Goliath', 'Half-Elf', 'Half-Orc', 'Halfling', 'Human', 'Orc', 'Tiefling'];

const ALIGNMENTS = ['Lawful Good', 'Neutral Good', 'Chaotic Good', 'Lawful Neutral', 'True Neutral', 'Chaotic Neutral', 'Lawful Evil', 'Neutral Evil', 'Chaotic Evil', 'Unaligned'];

const HIT_DICE = [6, 8, 10, 12];

const MAX_COINS = 99999999; // of one kind
const COINS = ['cp' => 'Copper', 'sp' => 'Silver', 'ep' => 'Electrum', 'gp' => 'Gold', 'pp' => 'Platinum'];

const FULL_CASTER_SLOTS = [
    1  => [2],
    2  => [3],
    3  => [4, 2],
    4  => [4, 3],
    5  => [4, 3, 2],
    6  => [4, 3, 3],
    7  => [4, 3, 3, 1],
    8  => [4, 3, 3, 2],
    9  => [4, 3, 3, 3, 1],
    10 => [4, 3, 3, 3, 2],
    11 => [4, 3, 3, 3, 2, 1],
    12 => [4, 3, 3, 3, 2, 1],
    13 => [4, 3, 3, 3, 2, 1, 1],
    14 => [4, 3, 3, 3, 2, 1, 1],
    15 => [4, 3, 3, 3, 2, 1, 1, 1],
    16 => [4, 3, 3, 3, 2, 1, 1, 1],
    17 => [4, 3, 3, 3, 2, 1, 1, 1, 1],
    18 => [4, 3, 3, 3, 3, 1, 1, 1, 1],
    19 => [4, 3, 3, 3, 3, 2, 1, 1, 1],
    20 => [4, 3, 3, 3, 3, 2, 2, 1, 1],
];

function ability_modifier(int $score): int
{
    return (int) floor(($score - 10) / 2);
}

function proficiency_bonus(int $level): int
{
    return 2 + intdiv($level - 1, 4);
}

function signed(int $n): string
{
    return $n < 0 ? '−' . abs($n) : '+' . $n;
}

/** Slot totals for spell levels 1 to 9, as a list of nine numbers. */
function slots_for(string $progression, int $level): array
{
    if ($progression === 'pact') {
        $slots = array_fill(0, 9, 0);
        $slots[min(5, intdiv($level + 1, 2)) - 1] = match (true) {
            $level >= 17 => 4,
            $level >= 11 => 3,
            $level >= 2  => 2,
            default      => 1,
        };
        return $slots;
    }
    $casterLevel = $progression === 'half' ? intdiv($level + 1, 2) : $level;
    return array_pad(FULL_CASTER_SLOTS[$casterLevel], 9, 0);
}

/** Every number on the sheet that is worked out rather than typed in. */
function derived_stats(array $c): array
{
    $prof = proficiency_bonus($c['level']);
    $mods = $saves = $skills = [];
    foreach (ABILITIES as $a => $_) {
        $mods[$a] = ability_modifier($c["score_$a"]);
        $saves[$a] = $mods[$a] + (in_array($a, $c['saves'], true) ? $prof : 0);
    }
    foreach (SKILLS as $key => [, $a]) {
        $skills[$key] = $mods[$a] + $prof * ($c['skills'][$key] ?? 0);
    }
    $spellMod = $c['spell_ability'] ? $mods[$c['spell_ability']] : null;
    return [
        'prof'               => $prof,
        'mods'               => $mods,
        'saves'              => $saves,
        'skills'             => $skills,
        'initiative'         => $mods['dex'] + $c['initiative_bonus'],
        'passive_perception' => 10 + $skills['perception'],
        'spell_attack'       => $spellMod === null ? null : $prof + $spellMod,
        'spell_dc'           => $spellMod === null ? null : 8 + $prof + $spellMod,
    ];
}

function damage_bonus(array $attack, array $derived): int
{
    // Spell damage doesn't normally include the ability modifier.
    return empty($attack['is_spell']) ? $derived['mods'][$attack['ability']] + $attack['bonus'] : 0;
}

function attack_bonus(array $attack, array $derived): int
{
    return $derived['mods'][$attack['ability']] + $attack['bonus'] + ($attack['proficient'] ? $derived['prof'] : 0);
}

function spell_attack(string $name, string $ability, string $damage = '', string $notes = ''): array
{
    return ['name' => $name, 'ability' => $ability, 'proficient' => 1, 'bonus' => 0, 'damage' => $damage, 'notes' => $notes, 'is_spell' => true];
}

/** The character's own attacks: weapons by id, then spells that use an attack roll as "spell-id". */
function own_attacks(array $c): array
{
    $attacks = array_column($c['attacks'], null, 'id');
    if ($c['spell_ability']) {
        foreach ($c['spells'] as $spell) {
            if ($spell['attack_roll']) {
                $kind = $spell['level'] ? "Level {$spell['level']} spell" : 'Cantrip';
                $attacks["spell-{$spell['id']}"] = spell_attack($spell['name'], $c['spell_ability'], $spell['damage'], $kind) + ['level' => (int) $spell['level']];
            }
        }
    }
    return $attacks;
}

/** A spell without an attack roll, such as "Cure Wounds (level 1, heals 2d8+3)". */
function spell_line(array $spell): string
{
    $heals = !empty($spell['heals']); // sheets copied into older encounters don't say
    $does = $heals ? rtrim("heals {$spell['damage']}") : $spell['damage'];
    return $spell['name'] . ' (' . ($spell['level'] ? "level {$spell['level']}" : 'cantrip') . ($does === '' ? '' : ", $does") . ')';
}

/** Attacks anyone can make, for when the weapon isn't saved on the sheet. All count as proficient. */
function general_attacks(array $c): array
{
    $attack = fn(string $name, string $ability, string $damage = ''): array =>
        ['name' => $name, 'ability' => $ability, 'proficient' => 1, 'bonus' => 0, 'damage' => $damage];
    $attacks = [
        'melee'   => $attack('Melee attack', 'str'),
        'ranged'  => $attack('Ranged attack', 'dex'),
        'unarmed' => $attack('Unarmed strike', 'str', '1'),
    ];
    if ($c['spell_ability']) {
        $attacks['spell'] = spell_attack('Spell attack', $c['spell_ability']);
    }
    return $attacks;
}

/** To-hit bonus and damage text for one attack, such as ['+5', '1d8+3']. */
function attack_line(array $attack, array $derived): array
{
    $extra = damage_bonus($attack, $derived);
    $damage = $attack['damage'];
    if ($damage !== '' && $extra !== 0) {
        $damage .= signed($extra);
    }
    return [signed(attack_bonus($attack, $derived)), $damage];
}

/** Temporary hit points soak damage first. */
function take_damage(array $c, int $amount): array
{
    $soaked = min($c['temp_hp'], $amount);
    $c['temp_hp'] -= $soaked;
    $c['current_hp'] = max(0, $c['current_hp'] - ($amount - $soaked));
    return $c;
}

/** Roll a d20. Returns [the roll that counts, the other die or null]. */
function roll_d20(string $mode): array
{
    $natural = random_int(1, 20);
    if ($mode === 'normal') {
        return [$natural, null];
    }
    $other = random_int(1, 20);
    [$low, $high] = [min($natural, $other), max($natural, $other)];
    return $mode === 'advantage' ? [$high, $low] : [$low, $high];
}

/** True for a hit or a successful save, false for a miss or failure, null if there is no target to compare with. */
function roll_outcome(string $kind, int $natural, int $total, ?int $target): ?bool
{
    if ($kind !== 'save' && $natural === 20) {
        return true;
    }
    if ($kind !== 'save' && $natural === 1) {
        return false;
    }
    return $target === null ? null : $total >= $target;
}

function is_critical(array $roll): bool
{
    return $roll['kind'] === 'attack' && (int) $roll['natural_roll'] === 20;
}

function outcome_label(string $kind, bool $success, int $natural): string
{
    if ($kind === 'attack') {
        return $success ? ($natural === 20 ? 'Critical hit' : 'Hit') : 'Miss';
    }
    return $success ? 'Success' : 'Failure';
}

/** A natural 20 wakes the character with 1 HP, and a natural 1 counts as two failures. */
function apply_death_save(array $c, int $natural, bool $success): array
{
    if ($natural === 20) {
        return heal($c, 1);
    }
    if ($success) {
        $c['death_successes'] = min(3, $c['death_successes'] + 1);
    } else {
        $c['death_failures'] = min(3, $c['death_failures'] + ($natural === 1 ? 2 : 1));
    }
    return $c;
}

/**
 * Break dice text such as "2d6+1d4" or "1d8 fire" into [sign, count, sides]
 * parts. A plain number has 0 sides. Returns null if it isn't dice.
 */
function parse_dice(string $text): ?array
{
    $term = '(?:[1-9]\d?)?d(?:100|[1-9]\d?)|\d{1,3}';
    if (!preg_match("/^((?:$term)(?:\s*[+-]\s*(?:$term))*)(?:\s+[a-z ,]+)?$/iD", trim($text), $match)) {
        return null;
    }
    preg_match_all("/([+-]?)\s*($term)/i", $match[1], $terms, PREG_SET_ORDER);
    return array_map(function (array $t): array {
        $sign = $t[1] === '-' ? -1 : 1;
        $bits = explode('d', strtolower($t[2]));
        return count($bits) === 1 ? [$sign, (int) $bits[0], 0] : [$sign, (int) ($bits[0] ?: 1), (int) $bits[1]];
    }, $terms);
}

/** Roll dice text. A critical hit doubles the dice but not plain numbers. */
function roll_dice(string $text, bool $critical): ?int
{
    $parts = parse_dice($text);
    if ($parts === null) {
        return null;
    }
    $total = 0;
    foreach ($parts as [$sign, $count, $sides]) {
        if ($sides === 0) {
            $total += $sign * $count;
            continue;
        }
        for ($i = $critical ? $count * 2 : $count; $i > 0; $i--) {
            $total += $sign * random_int(1, $sides);
        }
    }
    return $total;
}

/** Any healing ends death saving throws. */
function heal(array $c, int $amount): array
{
    if ($amount > 0) {
        $c['current_hp'] = min($c['max_hp'], $c['current_hp'] + $amount);
        $c['death_successes'] = $c['death_failures'] = 0;
    }
    return $c;
}

function long_rest(array $c): array
{
    $c['current_hp'] = $c['max_hp'];
    $c['temp_hp'] = $c['hit_dice_used'] = $c['death_successes'] = $c['death_failures'] = 0;
    return $c;
}

/** Keep the character's wounds, but let a higher maximum raise current HP too. */
function hp_after_max_change(int $current, int $oldMax, int $newMax): int
{
    return min($newMax, $current + max(0, $newMax - $oldMax));
}

/** Coins split between people as evenly as they go. The first ones get the coins that are left over. */
function split_coins(int $amount, int $people): array
{
    return array_map(fn($i) => intdiv($amount, $people) + ($i < $amount % $people ? 1 : 0), range(0, $people - 1));
}
