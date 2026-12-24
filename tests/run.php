<?php
declare(strict_types=1);

// Checks the game rules. Needs no database: php tests/run.php

require dirname(__DIR__) . '/src/rules.php';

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
check('unskilled attack', attack_line(['ability' => 'str', 'proficient' => 0, 'bonus' => 0, 'damage' => '1d4'], $stats), ['−1', '1d4−1']);

$c = ['current_hp' => 10, 'max_hp' => 20, 'temp_hp' => 4, 'hit_dice_used' => 3, 'death_successes' => 1, 'death_failures' => 2];
$hurt = take_damage($c, 6);
check('temp HP goes first', [$hurt['temp_hp'], $hurt['current_hp']], [0, 8]);
check('HP stops at 0', take_damage($c, 99)['current_hp'], 0);
$healed = heal($c, 99);
check('healing stops at the maximum', $healed['current_hp'], 20);
check('healing clears death saves', [$healed['death_successes'], $healed['death_failures']], [0, 0]);
check('long rest', array_values(long_rest($c)), [20, 20, 0, 0, 0, 0]);
check('levelling up raises current HP', hp_after_max_change(15, 20, 27), 22);
check('a lower maximum caps current HP', hp_after_max_change(20, 20, 12), 12);

echo $failures ? "$failures failed.\n" : "All rules checks passed.\n";
exit($failures ? 1 : 0);
