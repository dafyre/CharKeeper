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

/** To-hit bonus and damage text for one attack, such as ['+5', '1d8+3']. */
function attack_line(array $attack, array $derived): array
{
    $mod = $derived['mods'][$attack['ability']];
    $hit = $mod + $attack['bonus'] + ($attack['proficient'] ? $derived['prof'] : 0);
    $extra = $mod + $attack['bonus'];
    $damage = $attack['damage'];
    if ($damage !== '' && $extra !== 0) {
        $damage .= signed($extra);
    }
    return [signed($hit), $damage];
}

/** Temporary hit points soak damage first. */
function take_damage(array $c, int $amount): array
{
    $soaked = min($c['temp_hp'], $amount);
    $c['temp_hp'] -= $soaked;
    $c['current_hp'] = max(0, $c['current_hp'] - ($amount - $soaked));
    return $c;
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
