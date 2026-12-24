<?php
declare(strict_types=1);

// Checks the game rules. Needs no database: php tests/run.php

require dirname(__DIR__) . '/src/rules.php';
require dirname(__DIR__) . '/src/encounters.php';
require dirname(__DIR__) . '/src/items.php';
require dirname(__DIR__) . '/src/portraits.php';
require dirname(__DIR__) . '/src/campaigns.php';
require dirname(__DIR__) . '/src/fog.php';
require dirname(__DIR__) . '/src/map_objects.php';
require dirname(__DIR__) . '/src/maps.php';

$failures = 0;
function check(string $what, mixed $actual, mixed $expected): void
{
    global $failures;
    if ($actual !== $expected) {
        $failures++;
        echo "FAIL  $what: expected " . json_encode($expected) . ', got ' . json_encode($actual) . "\n";
    }
}

foreach ([1 => -5, 7 => -2, 9 => -1, 10 => 0, 11 => 0, 15 => 2, 20 => 5, 30 => 10] as $score => $mod) {
    check("modifier for $score", ability_modifier($score), $mod);
}
foreach ([1 => 2, 4 => 2, 5 => 3, 9 => 4, 13 => 5, 17 => 6, 20 => 6] as $level => $bonus) {
    check("proficiency at level $level", proficiency_bonus($level), $bonus);
}

check('wizard 5 slots', slots_for('full', 5), [4, 3, 2, 0, 0, 0, 0, 0, 0]);
check('paladin 5 slots', slots_for('half', 5), [4, 2, 0, 0, 0, 0, 0, 0, 0]);
check('paladin 20 slots', slots_for('half', 20), [4, 3, 3, 3, 2, 0, 0, 0, 0]);
check('warlock 1 slots', slots_for('pact', 1), [1, 0, 0, 0, 0, 0, 0, 0, 0]);
check('warlock 3 slots', slots_for('pact', 3), [0, 2, 0, 0, 0, 0, 0, 0, 0]);
check('warlock 11 slots', slots_for('pact', 11), [0, 0, 0, 0, 3, 0, 0, 0, 0]);

$rogue = [
    'level' => 5, 'score_str' => 8, 'score_dex' => 18, 'score_con' => 14, 'score_int' => 12, 'score_wis' => 13, 'score_cha' => 10,
    'saves' => ['dex', 'int'], 'skills' => ['stealth' => 2, 'perception' => 1], 'initiative_bonus' => 0, 'spell_ability' => 'int',
];
$stats = derived_stats($rogue);
check('proficient save', $stats['saves']['dex'], 7);
check('plain save', $stats['saves']['str'], -1);
check('expertise', $stats['skills']['stealth'], 10);
check('plain skill', $stats['skills']['athletics'], -1);
check('passive perception', $stats['passive_perception'], 14);
check('spell save DC', $stats['spell_dc'], 12);
check('spell attack', $stats['spell_attack'], 4);
check('attack', attack_line(['ability' => 'dex', 'proficient' => 1, 'bonus' => 1, 'damage' => '1d6'], $stats), ['+8', '1d6+5']);
check('general attacks', array_map(fn($a) => attack_bonus($a, $stats), general_attacks($rogue)), ['melee' => 2, 'ranged' => 7, 'unarmed' => 2, 'spell' => 4]);
$spells = [
    ['id' => 7, 'name' => 'Fire Bolt', 'level' => 0, 'attack_roll' => 1, 'damage' => '2d10'],
    ['id' => 8, 'name' => 'Shield', 'level' => 1, 'attack_roll' => 0, 'damage' => ''],
];
$own = own_attacks(['attacks' => [['id' => 3, 'name' => 'Dagger']], 'spells' => $spells] + $rogue);
check('attack spells join weapons', array_keys($own), [3, 'spell-7']);
check('spell damage has no modifier', attack_line($own['spell-7'], $stats), ['+4', '2d10']);
check('spell without healing', spell_line($spells[0]), 'Fire Bolt (cantrip, 2d10)');
check('healing spell', spell_line(['name' => 'Cure Wounds', 'level' => 1, 'heals' => 1, 'damage' => '2d8+3']), 'Cure Wounds (level 1, heals 2d8+3)');
check('healing spell without dice', spell_line(['name' => 'Heal', 'level' => 6, 'heals' => 1, 'damage' => '']), 'Heal (level 6, heals)');
check('item used on an ally', item_message('Ann', 'Bob', 'Potion', 7, '7'), 'Ann uses Potion on Bob: heals 7. Typed in: amount 7.');
check('item used on oneself', item_message('Ann', 'Ann', 'Potion', 0, ''), 'Ann uses Potion: heals 0.');
check('unskilled attack', attack_line(['ability' => 'str', 'proficient' => 0, 'bonus' => 0, 'damage' => '1d4'], $stats), ['−1', '1d4−1']);

$c = ['current_hp' => 10, 'max_hp' => 20, 'temp_hp' => 4, 'hit_dice_used' => 3, 'death_successes' => 1, 'death_failures' => 2];
$hurt = take_damage($c, 6);
check('temp HP goes first', [$hurt['temp_hp'], $hurt['current_hp']], [0, 8]);
check('HP stops at 0', take_damage($c, 99)['current_hp'], 0);
$healed = heal($c, 99);
check('healing stops at the maximum', $healed['current_hp'], 20);
check('healing clears death saves', [$healed['death_successes'], $healed['death_failures']], [0, 0]);
check('no target, no outcome', roll_outcome('attack', 12, 17, null), null);
check('meeting the AC hits', roll_outcome('attack', 10, 15, 15), true);
check('natural 1 always misses', roll_outcome('attack', 1, 30, 10), false);
check('natural 20 always hits', roll_outcome('attack', 20, 22, 30), true);
check('natural 20 is not special on a save', roll_outcome('save', 20, 19, 25), false);
$down = ['current_hp' => 0] + $c;
check('death save success', apply_death_save($down, 10, true)['death_successes'], 2);
check('natural 1 is two failures', apply_death_save(['death_failures' => 0] + $down, 1, false)['death_failures'], 2);
check('natural 20 wakes you', apply_death_save($down, 20, true)['current_hp'], 1);
check('dice', parse_dice('2d6 + d4-1'), [[1, 2, 6], [1, 1, 4], [-1, 1, 0]]);
check('dice with a damage type', parse_dice('1d8 slashing'), [[1, 1, 8]]);
check('percentile die', parse_dice('1d100'), [[1, 1, 100]]);
check('not dice', parse_dice('see notes'), null);
check('no dice', parse_dice(''), null);
check('critical doubles dice only', roll_dice('3d1+2', true), 8);
check('long rest', array_values(long_rest($c)), [20, 20, 0, 0, 0, 0]);
check('levelling up raises current HP', hp_after_max_change(15, 20, 27), 22);
check('a lower maximum caps current HP', hp_after_max_change(20, 20, 12), 12);

$roll = fn(int $natural, int $modifier): array => ['natural_roll' => $natural, 'modifier' => $modifier];
check('higher initiative goes first', first_to_act([$roll(10, 1), $roll(9, 5)], [18, 10]), 1);
check('Dexterity breaks a tie', first_to_act([$roll(10, 4), $roll(12, 2)], [18, 14]), 0);
$side = ['current_hp' => 9, 'max_hp' => 9, 'temp_hp' => 0, 'slots' => [1 => ['total' => 2, 'used' => 2], 3 => ['total' => 1, 'used' => 0]]];
$fight = ['round' => 1, 'turn' => 1, 'first' => 1, 'winner' => null, 'sides' => [$side, $side]];
[, $fight] = next_turn($fight);
check('same round for the second fighter', [$fight['round'], $fight['turn']], [1, 0]);
[, $fight] = next_turn($fight);
check('new round after both', [$fight['round'], $fight['turn']], [2, 1]);
check('nobody has won yet', settle_winner($fight)['winner'], null);
$fight['sides'][1]['current_hp'] = 0;
check('last one standing wins', settle_winner($fight)['winner'], 0);
[$spent, $level] = spend_slot($side, 1, null);
check('lowest slot that is left', [$level, $spent['slots'][3]['used']], [3, 1]);
check('cantrips are free', spend_slot($side, 0, null), [$side, null]);
check('no slots on the sheet', spend_slot(['slots' => []], 3, null)[1], null);
foreach (['used up' => [1, 1], 'too low' => [3, 1], 'none high enough' => [4, null]] as $what => [$spell, $chosen]) {
    try {
        spend_slot($side, $spell, $chosen);
        check("slot refused: $what", 'allowed', 'refused');
    } catch (InvalidArgumentException) {
    }
}
check('rested start', starting_side(['slots' => $side['slots']] + $c, true)['slots'][1]['used'], 0);

$inFight = fn(string $key, ?int $initiative, int $bonus): array => ['key' => $key, 'initiative' => $initiative, 'bonus' => $bonus];
$order = fight_order(['c1' => $inFight('c1', 12, 1), 'c2' => $inFight('c2', null, 9), 'm1' => $inFight('m1', 12, 3), 'm2' => $inFight('m2', 20, 0)]);
check('fight order', $order, ['m2', 'm1', 'c1']);
check('next turn', step_turn($order, 'm2', 1, 1), ['m1', 1]);
check('the round goes up at the end of the order', step_turn($order, 'c1', 1, 1), ['m2', 2]);
check('fallen creatures are skipped', step_turn($order, 'c1', 1, 1, ['m2']), ['m1', 2]);
check('back a turn', step_turn($order, 'm2', 2, -1), ['c1', 1]);
check('no going back past the start', step_turn($order, 'm2', 1, -1), ['m2', 1]);
check('everyone down still moves on', step_turn(['m1', 'm2'], 'm1', 1, 1, ['m1', 'm2']), ['m2', 1]);
check('conditions', [condition_word(10, 10), condition_word(6, 10), condition_word(5, 10), condition_word(0, 10)], ['Unhurt', 'Hurt', 'Bloodied', 'Down']);
$icon = ['key' => 'c1', 'mine' => true, 'map_x' => 5];
$table = ['gm_mode' => false, 'round' => 1, 'turn' => 'c1'];
check('move on your turn', can_move($table, $icon), true);
check('not on another turn', can_move(['turn' => 'm1'] + $table, $icon), false);
check('first placing is always allowed', can_move(['turn' => 'm1'] + $table, ['map_x' => null] + $icon), true);
check('free to move outside a fight', can_move(['round' => 0, 'turn' => ''] + $table, $icon), true);
check('not someone else’s icon', can_move(['round' => 0, 'turn' => ''] + $table, ['mine' => false] + $icon), false);
check('GM mode moves anyone', can_move(['gm_mode' => true, 'turn' => 'm1'] + $table, ['mine' => false] + $icon), true);

$lived = ['is_character' => true, 'initiative' => 10, 'death_failures' => 0, 'current_hp' => 0];
check('who survived a fight', array_keys(fight_survivors([
    'down' => $lived, 'dead' => ['death_failures' => 3] + $lived, 'away' => ['initiative' => null] + $lived, 'creature' => ['is_character' => false] + $lived,
])), ['down']);

check('coins split with some left over', split_coins(8, 3), [3, 3, 2]);
check('fewer coins than people', split_coins(1, 3), [1, 0, 0]);

foreach (OBJECT_KINDS as $kind => $about) {
    foreach ($about['opens'] ? [0, 1] : [0] as $opened) {
        check("picture of a $kind", is_file(dirname(__DIR__) . '/public/' . object_picture(['kind' => $kind, 'opened' => $opened])), true);
    }
}
check('contents in words', array_values(contents_words(['coins' => ['gp' => 1200], 'items' => [['name' => 'Rope', 'quantity' => 2]]])), ['1,200 gold', 'Rope ×2']);

$at = fn(int $user, ?int $map, int $isGm = 0): array => ['user_id' => $user, 'map_id' => $map, 'is_gm' => $isGm];
$maps = [4 => ['id' => 4], 7 => ['id' => 7], 9 => ['id' => 9]];
check('nobody placed: the first map', map_views($maps, [$at(1, null)], 1), ['home_map' => 4, 'open_maps' => [4], 'my_maps' => [4]]);
check('a split party', map_views($maps, [$at(1, 7), $at(2, 4), $at(3, 7), $at(5, null), $at(6, 9, 1)], 2), ['home_map' => 7, 'open_maps' => [4, 7], 'my_maps' => [4]]);
check('not on a map yet: where most are', map_views($maps, [$at(1, 7), $at(2, 4), $at(3, 7), $at(5, null)], 5)['my_maps'], [7]);
check('no maps', map_views([], [$at(1, null)], 1), ['home_map' => null, 'open_maps' => [], 'my_maps' => []]);
$square = ['width' => 1000, 'height' => 1000, 'icon_size' => 6];
check('arriving below the stairs', arrival_spot($square, 5000, 5000, []), [5000, 5810]);
check('the next one stands elsewhere', arrival_spot($square, 5000, 5000, [[5000, 5810]]) !== [5000, 5810], true);
check('arriving at the edge stays on the map', max(arrival_spot($square, 10000, 10000, [])) <= MAP_UNITS, true);

$foggy = ['width' => 960, 'height' => 480, 'fog' => 1, 'explored' => ''];
check('fog grid follows the shape of the map', fog_grid(960, 480), [48, 24]);
check('a new map is covered', in_fog($foggy, 0, 0), true);
check('an icon off the map is not in the fog', in_fog($foggy, null, null), false);
check('no fog when it is off', in_fog(['fog' => 0] + $foggy, 0, 0), false);
$cells = str_repeat('0', 48 * 24);
$cells[48 * 24 - 1] = '1';
check('the last cell is the far corner', in_fog(['explored' => $cells] + $foggy, MAP_UNITS, MAP_UNITS), false);
check('and the one beside it is covered', in_fog(['explored' => $cells] + $foggy, MAP_UNITS - 300, MAP_UNITS), true);
check('fog drawn in runs', fog_path(['width' => 100, 'height' => 1, 'explored' => '1' . str_repeat('0', 46) . '1', 'fog' => 1]), 'M1 0h46v1h-46z');
check('brush covers a circle', count(cells_around($foggy, 5000, 5000, 1)), 4);
if (can_fog('image/png')) {
    $picture = imagecreatetruecolor(960, 480);
    imagefill($picture, 0, 0, imagecolorallocate($picture, 255, 0, 0));
    ob_start();
    imagepng($picture);
    $painted = imagecreatefromstring(paint_fog(ob_get_clean(), ['explored' => $cells] + $foggy));
    check('covered part of the picture is gone', imagecolorat($painted, 100, 100) >> 16 < 60, true);
    check('explored part of the picture is there', imagecolorat($painted, 950, 470) >> 16 > 200, true);
}

$portraits = array_merge(...array_values(PORTRAITS));
$files = array_map(fn($file) => basename($file, '.webp'), glob(dirname(__DIR__) . '/public/assets/portraits/*.webp'));
check('every portrait image is credited', array_diff($files, array_keys($portraits)), []);
check('every credited portrait has an image', array_diff(array_keys($portraits), $files), []);
$credits = explode('## Portrait credits', file_get_contents(dirname(__DIR__) . '/README.md'))[1] ?? '';
foreach ($portraits as $key => $portrait) {
    $row = preg_quote($portrait['author'], '/') . ' \\|[^\n]*\b' . preg_quote($portrait['label'], '/') . '\b[^\n]*\\| ' . preg_quote(PORTRAIT_LICENSES[$portrait['license']][0], '/');
    check("README credits $key", preg_match("/$row/u", $credits), 1);
}
$png = fn(int $width, int $height): string => "\x89PNG\r\n\x1a\n" . pack('NA4NNC5N', 13, 'IHDR', $width, $height, 8, 6, 0, 0, 0, 0);
check('picture of the right size', picture_problem($png(320, 320)), null);
check('picture that is too big', is_string(picture_problem($png(321, 320))), true);
check('picture that is too small', is_string(picture_problem($png(320, 200))), true);
check('not a picture', is_string(picture_problem('<svg xmlns="http://www.w3.org/2000/svg" width="320" height="320"/>')), true);
$odd = array_filter($files, function (string $key): bool {
    [$width, $height] = getimagesize(dirname(__DIR__) . "/public/assets/portraits/$key.webp");
    return $width !== $height || $width > PORTRAIT_SIZE;
});
check('built-in portraits are square and no bigger than uploads', $odd, []);
check('unknown portrait', find_portrait('../../config'), null);

echo $failures ? "$failures failed.\n" : "All rules checks passed.\n";
exit($failures ? 1 : 0);
