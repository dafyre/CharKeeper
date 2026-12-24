<?php
declare(strict_types=1);

// The portraits a character can use, with the artist and license of each one.
// All of them come from The Battle for Wesnoth 1.18.8, https://www.wesnoth.org/,
// and are cropped and resized from the original, which 'source' names.
//
// To add one: save a square WebP as public/assets/portraits/KEY.webp, then list it
// here and in the README's credits. Only use art whose license lets you share it.
// Keys are saved with characters, so don't rename or reuse them.

const PORTRAIT_SIZE = 320; // width and height in pixels: the most for built-in portraits, exactly this for uploads
const MAX_UPLOADS = 50;    // pictures one person can keep
const MAX_UPLOAD_BYTES = 512 * 1024;
const UPLOAD_TYPES = ['image/webp', 'image/png', 'image/jpeg'];

const PORTRAIT_LICENSES = [
    'GPL-2.0-or-later' => ['GPL 2 or later', 'assets/portraits/COPYING.txt'],
    'CC-BY-SA-4.0'     => ['CC BY-SA 4.0', 'https://creativecommons.org/licenses/by-sa/4.0/'],
];
const PORTRAIT_SOURCE = 'https://sourceforge.net/projects/wesnoth/files/wesnoth-1.18/wesnoth-1.18.8/';

const PORTRAITS = [
    'Humans' => [
        'human-swordsman' => [
            'label' => 'Human swordsman', 'author' => 'Santiago Iborra (Quellion)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/humans/swordsman-2.webp',
        ],
        'human-swordswoman' => [
            'label' => 'Human swordswoman', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/campaigns/Heir_To_The_Throne/images/portraits/lisar.webp',
        ],
        'human-knight' => [
            'label' => 'Human knight', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/core/images/portraits/humans/royal-warrior.webp',
        ],
        'human-paladin' => [
            'label' => 'Human paladin', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/campaigns/Heir_To_The_Throne/images/portraits/moremirmu.webp',
        ],
        'human-commander' => [
            'label' => 'Human commander', 'author' => 'doofus-01', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/campaigns/Under_the_Burning_Suns/images/portraits/commander.webp',
        ],
        'human-duelist' => [
            'label' => 'Human duelist', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/humans/duelist.webp',
        ],
        'human-barbarian' => [
            'label' => 'Human barbarian', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/humans/bandit.webp',
        ],
        'human-ranger' => [
            'label' => 'Human ranger', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/humans/ranger.webp',
        ],
        'human-falconer' => [
            'label' => 'Human falconer', 'author' => 'doofus-01', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/core/images/portraits/dunefolk/falconer.webp',
        ],
        'human-thief' => [
            'label' => 'Human thief', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/humans/thief.webp',
        ],
        'human-rogue' => [
            'label' => 'Human rogue', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/humans/thief+female.webp',
        ],
        'human-outlaw' => [
            'label' => 'Human outlaw', 'author' => 'Kathrin Polikeit (Kitty) and Dan Gerhards (beetlenaut)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/campaigns/Secrets_of_the_Ancients/images/portraits/shynal-outlaw.webp',
        ],
        'human-monk' => [
            'label' => 'Human monk', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/humans/mage-silver.webp',
        ],
        'human-cleric' => [
            'label' => 'Human cleric', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/humans/mage-white+female.webp',
        ],
        'human-old-wizard' => [
            'label' => 'Old human wizard', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/campaigns/Heir_To_The_Throne/images/portraits/delfador.webp',
        ],
        'human-fire-mage' => [
            'label' => 'Human fire mage', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/campaigns/Under_the_Burning_Suns/images/portraits/elyssa.webp',
        ],
        'human-mage' => [
            'label' => 'Human mage', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/humans/mage-red+female.webp',
        ],
        'human-warlock' => [
            'label' => 'Human warlock', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/humans/dark-adept+female.webp',
        ],
        'human-necromancer' => [
            'label' => 'Human necromancer', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/humans/necromancer+female.webp',
        ],
        'human-alchemist' => [
            'label' => 'Human alchemist', 'author' => 'Marcus Rosén (sleepwalker)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/dunefolk/herbalist.webp',
        ],
    ],
    'Elves' => [
        'elf-warrior' => [
            'label' => 'Elf warrior', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/elves/hero.webp',
        ],
        'elf-lord' => [
            'label' => 'Elf lord', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/elves/high-lord.webp',
        ],
        'elf-archer' => [
            'label' => 'Elf archer', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/elves/marksman+female.webp',
        ],
        'elf-ranger' => [
            'label' => 'Elf ranger', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/elves/ranger.webp',
        ],
        'elf-druid' => [
            'label' => 'Elf druid', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/elves/druid.webp',
        ],
        'elf-sorceress' => [
            'label' => 'Elf sorceress', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/core/images/portraits/elves/sorceress.webp',
        ],
        'desert-elf-scout' => [
            'label' => 'Desert elf scout', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/campaigns/Under_the_Burning_Suns/images/portraits/kaleh.webp',
        ],
        'desert-elf-hunter' => [
            'label' => 'Desert elf hunter', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/campaigns/Under_the_Burning_Suns/images/portraits/nym.webp',
        ],
        'desert-elf-guard' => [
            'label' => 'Desert elf guard', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/campaigns/Under_the_Burning_Suns/images/portraits/quenoth/fighter.webp',
        ],
        'desert-elf-mystic' => [
            'label' => 'Desert elf mystic', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/campaigns/Under_the_Burning_Suns/images/portraits/quenoth/mystic.webp',
        ],
        'desert-elf-fire-singer' => [
            'label' => 'Desert elf fire singer', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/campaigns/Under_the_Burning_Suns/images/portraits/quenoth/sun_singer.webp',
        ],
    ],
    'Dwarves' => [
        'dwarf-fighter' => [
            'label' => 'Dwarf fighter', 'author' => 'Phil Barber (thespaceinvader)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/dwarves/fighter-2.webp',
        ],
        'dwarf-lord' => [
            'label' => 'Dwarf lord', 'author' => 'Phil Barber (thespaceinvader)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/dwarves/lord.webp',
        ],
        'dwarf-berserker' => [
            'label' => 'Dwarf berserker', 'author' => 'Phil Barber (thespaceinvader)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/dwarves/ulfserker.webp',
        ],
        'dwarf-runesmith' => [
            'label' => 'Dwarf runesmith', 'author' => 'Phil Barber (thespaceinvader)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/dwarves/runemaster.webp',
        ],
        'dwarf-explorer' => [
            'label' => 'Dwarf explorer', 'author' => 'Phil Barber (thespaceinvader)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/dwarves/explorer.webp',
        ],
    ],
    'Orcs, goblins and trolls' => [
        'orc-warrior' => [
            'label' => 'Orc warrior', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/orcs/grunt-2.webp',
        ],
        'orc-chieftain' => [
            'label' => 'Orc chieftain', 'author' => 'Phil Barber (thespaceinvader) and Christian Sirviö (Girgistian)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/campaigns/Son_Of_The_Black_Eye/images/portraits/albrock.webp',
        ],
        'orc-shaman' => [
            'label' => 'Orc shaman', 'author' => 'Phil Barber (thespaceinvader) and Christian Sirviö (Girgistian)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/campaigns/Son_Of_The_Black_Eye/images/portraits/orcish_shaman.webp',
        ],
        'goblin-spear-carrier' => [
            'label' => 'Goblin spear carrier', 'author' => 'bera (Bora Orcal)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/goblins/impaler.webp',
        ],
        'goblin-herald' => [
            'label' => 'Goblin herald', 'author' => 'bera (Bora Orcal)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/goblins/rouser-2.webp',
        ],
        'troll-warrior' => [
            'label' => 'Troll warrior', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/trolls/troll-hero-alt.webp',
        ],
    ],
    'Dragonfolk, lizardfolk and serpents' => [
        'dragonfolk-champion' => [
            'label' => 'Dragonfolk champion', 'author' => 'Phil Barber (thespaceinvader) and Christian Sirviö (Girgistian)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/drakes/flameheart.webp',
        ],
        'dragonfolk-warrior' => [
            'label' => 'Dragonfolk warrior', 'author' => 'Phil Barber (thespaceinvader) and Christian Sirviö (Girgistian)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/drakes/clasher.webp',
        ],
        'dragonfolk-elder' => [
            'label' => 'Dragonfolk elder', 'author' => 'Phil Barber (thespaceinvader) and Christian Sirviö (Girgistian)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/drakes/hurricane.webp',
        ],
        'lizardfolk-seer' => [
            'label' => 'Lizardfolk seer', 'author' => 'Phil Barber (thespaceinvader)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/saurians/augur.webp',
        ],
        'serpentfolk-dancer' => [
            'label' => 'Serpentfolk blade dancer', 'author' => 'doofus-01', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/core/images/portraits/nagas/dirkfang.webp',
        ],
    ],
    'Sea, fey and beyond' => [
        'merfolk-enchantress' => [
            'label' => 'Merfolk enchantress', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/merfolk/enchantress.webp',
        ],
        'merfolk-guard' => [
            'label' => 'Merfolk guard', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/merfolk/hoplite.webp',
        ],
        'fairy-queen' => [
            'label' => 'Fairy queen', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/elves/sylph.webp',
        ],
        'fairy-fire-dancer' => [
            'label' => 'Fairy fire dancer', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/campaigns/The_Rise_Of_Wesnoth/images/portraits/dionli.webp',
        ],
        'celestial' => [
            'label' => 'Celestial', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/campaigns/Under_the_Burning_Suns/images/portraits/eloh.webp',
        ],
        'treefolk' => [
            'label' => 'Treefolk', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/woses/wose.webp',
        ],
        'lich' => [
            'label' => 'Lich', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/undead/ancient-lich.webp',
        ],
    ],
    'Beasts' => [
        'giant-spider' => [
            'label' => 'Giant spider', 'author' => 'doofus-01', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/core/images/portraits/monsters/jumping-spider.webp',
        ],
        'giant-scorpion' => [
            'label' => 'Giant scorpion', 'author' => 'doofus-01', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/monsters/scorpion.webp',
        ],
        'giant-ant' => [
            'label' => 'Giant ant', 'author' => 'doofus-01', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/core/images/portraits/monsters/ant-giant.webp',
        ],
        'giant-beetle' => [
            'label' => 'Giant beetle', 'author' => 'doofus-01', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/core/images/portraits/monsters/scarab.webp',
        ],
        'giant-rat' => [
            'label' => 'Giant rat', 'author' => 'ZygoUgo', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/monsters/giant-rat.webp',
        ],
        'giant-bat' => [
            'label' => 'Giant bat', 'author' => 'doofus-01', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/core/images/portraits/monsters/bat-dread.webp',
        ],
        'raven' => [
            'label' => 'Raven', 'author' => 'doofus-01', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/core/images/portraits/monsters/raven.webp',
        ],
        'giant-eagle' => [
            'label' => 'Giant eagle', 'author' => 'doofus-01', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/core/images/portraits/monsters/roc.webp',
        ],
        'gray-wolf' => [
            'label' => 'Wolf', 'author' => 'doofus-01', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/core/images/portraits/wolves/wolf-great.webp',
        ],
        'dire-wolf' => [
            'label' => 'Dire wolf', 'author' => 'doofus-01', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/core/images/portraits/wolves/wolf-dark.webp',
        ],
        'bear' => [
            'label' => 'Bear', 'author' => 'doofus-01', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/core/images/portraits/monsters/bear.webp',
        ],
        'boar' => [
            'label' => 'Boar', 'author' => 'doofus-01', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/core/images/portraits/monsters/woodland_boar.webp',
        ],
        'crocodile' => [
            'label' => 'Crocodile', 'author' => 'doofus-01', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/core/images/portraits/monsters/crocodile.webp',
        ],
        'horse' => [
            'label' => 'Horse', 'author' => 'doofus-01', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/core/images/portraits/monsters/horse.webp',
        ],
    ],
    'Monsters' => [
        'red-dragon' => [
            'label' => 'Red dragon', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/monsters/fire-dragon.webp',
        ],
        'wyvern' => [
            'label' => 'Wyvern', 'author' => 'doofus-01', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/campaigns/Sceptre_of_Fire/images/portraits/monsters/wyrm.webp',
        ],
        'griffon' => [
            'label' => 'Griffon', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/monsters/gryphon.webp',
        ],
        'nightmare' => [
            'label' => 'Nightmare', 'author' => 'doofus-01', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/core/images/portraits/monsters/nightmare.webp',
        ],
        'ogre' => [
            'label' => 'Ogre', 'author' => 'Justin Nichols (JustinOperable)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/monsters/ogre.webp',
        ],
        'yeti' => [
            'label' => 'Yeti', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/monsters/yeti.webp',
        ],
        'young-troll' => [
            'label' => 'Young troll', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/trolls/whelp.webp',
        ],
        'goblin-wolf-rider' => [
            'label' => 'Goblin wolf rider', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/goblins/wolf-rider.webp',
        ],
        'naga-warrior' => [
            'label' => 'Naga warrior', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/nagas/myrmidon.webp',
        ],
        'mud-monster' => [
            'label' => 'Mud monster', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/monsters/giant-mudcrawler.webp',
        ],
        'fire-elemental' => [
            'label' => 'Fire elemental', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/monsters/fire_guardian.webp',
        ],
        'genie' => [
            'label' => 'Genie', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/core/images/portraits/monsters/jinn.webp',
        ],
        'flesh-golem' => [
            'label' => 'Flesh golem', 'author' => 'doofus-01', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/campaigns/Under_the_Burning_Suns/images/portraits/monsters/flesh_golem.webp',
        ],
        'giant-cuttlefish' => [
            'label' => 'Giant cuttlefish', 'author' => 'doofus-01', 'license' => 'CC-BY-SA-4.0',
            'source' => 'data/core/images/portraits/monsters/cuttlefish.webp',
        ],
    ],
    'Undead' => [
        'skeleton' => [
            'label' => 'Skeleton', 'author' => 'Chris Wilson (Valkier)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/undead/skeleton.webp',
        ],
        'skeleton-archer' => [
            'label' => 'Skeleton archer', 'author' => 'Chris Wilson (Valkier)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/undead/archer.webp',
        ],
        'skeleton-knight' => [
            'label' => 'Skeleton knight', 'author' => 'Chris Wilson (Valkier)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/undead/revenant.webp',
        ],
        'death-knight' => [
            'label' => 'Death knight', 'author' => 'Phil Barber (thespaceinvader) and Christian Sirviö (Girgistian)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/undead/death-knight.webp',
        ],
        'zombie' => [
            'label' => 'Zombie', 'author' => 'doofus-01', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/undead/walking-corpse.webp',
        ],
        'ghoul' => [
            'label' => 'Ghoul', 'author' => 'Chris Wilson (Valkier)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/undead/ghoul.webp',
        ],
        'ghost' => [
            'label' => 'Ghost', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/undead/ghost.webp',
        ],
        'wraith' => [
            'label' => 'Wraith', 'author' => 'Emilien Rotival (LordBob)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/undead/wraith.webp',
        ],
        'spectre' => [
            'label' => 'Spectre', 'author' => 'Kathrin Polikeit (Kitty)', 'license' => 'GPL-2.0-or-later',
            'source' => 'data/core/images/portraits/undead/spectre.webp',
        ],
    ],
];

/** Details of one portrait, or null if there is no such portrait. */
function find_portrait(string $key): ?array
{
    foreach (PORTRAITS as $group) {
        if (isset($group[$key])) {
            return $group[$key];
        }
    }
    return null;
}

/** Where a saved portrait's image is, or null if there is none, or it has been removed. */
function portrait_url(string $key): ?string
{
    if (find_portrait($key) !== null) {
        return "assets/portraits/$key.webp";
    }
    $id = array_search($key, uploaded_portraits(), true);
    return $id === false ? null : "portrait.php?id=$id";
}

/** The signed-in user's own pictures, newest first, as id => key. */
function uploaded_portraits(bool $refresh = false): array
{
    static $keys = null;
    if ($keys === null || $refresh) {
        $user = current_user();
        $ids = $user ? query('SELECT id FROM portrait_uploads WHERE user_id = ? ORDER BY id DESC', [$user['id']])->fetchAll(PDO::FETCH_COLUMN) : [];
        $keys = [];
        foreach ($ids as $id) {
            $keys[(int) $id] = "upload-$id";
        }
    }
    return $keys;
}

/**
 * Keep the picture sent with the edit form. Returns its key, or null if none was sent.
 * edit.js has already cropped it to size, so anything else is refused, not resized.
 */
function save_uploaded_portrait(int $userId, array $files, array &$errors): ?string
{
    $file = $files['picture'] ?? null;
    $status = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($status === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($status !== UPLOAD_ERR_OK || $file['size'] > MAX_UPLOAD_BYTES) {
        $errors[] = 'The picture didn’t upload. Choose it again under Portrait.';
        return null;
    }
    $image = file_get_contents($file['tmp_name']);
    $problem = picture_problem($image);
    if ($problem === null && count(uploaded_portraits()) >= MAX_UPLOADS) {
        $problem = 'You can keep ' . MAX_UPLOADS . ' pictures of your own. Remove one you don’t need first.';
    }
    if ($problem !== null) {
        $errors[] = $problem;
        return null;
    }
    query('INSERT INTO portrait_uploads (user_id, mime_type, image) VALUES (?, ?, ?)', [$userId, getimagesizefromstring($image)['mime'], $image]);
    $id = (int) db()->lastInsertId();
    return uploaded_portraits(true)[$id];
}

function picture_problem(string $image): ?string
{
    $info = @getimagesizefromstring($image);
    if (!$info || !in_array($info['mime'], UPLOAD_TYPES, true)) {
        return 'Choose a JPEG, PNG or WebP picture.';
    }
    if ($info[0] !== PORTRAIT_SIZE || $info[1] !== PORTRAIT_SIZE) {
        return 'Portraits are ' . PORTRAIT_SIZE . ' by ' . PORTRAIT_SIZE . ' pixels. Turn on JavaScript to crop a picture here, or crop it first.';
    }
    return null;
}

/** Remove some of a user's own pictures. Characters that used them go back to their initial. */
function remove_uploaded_portraits(int $userId, array $keys): void
{
    foreach (array_intersect(uploaded_portraits(), $keys) as $id => $key) {
        query("UPDATE characters SET portrait = '' WHERE user_id = ? AND portrait = ?", [$userId, $key]);
        query("UPDATE campaign_creatures SET portrait = '' WHERE portrait = ?", [$key]);
        query('DELETE FROM portrait_uploads WHERE id = ? AND user_id = ?', [$id, $userId]);
    }
}

/** A character's portrait, or their initial if they don't have one. Decorative: the name is always beside it. */
function portrait_html(string $key, string $name): string
{
    return portrait_img(portrait_url($key), $name);
}

function portrait_img(?string $url, string $name): string
{
    if ($url === null) {
        return '<span class="portrait" aria-hidden="true">' . e(mb_strtoupper(mb_substr($name, 0, 1))) . '</span>';
    }
    return '<img class="portrait" src="' . e($url) . '" alt="" width="320" height="320">';
}
