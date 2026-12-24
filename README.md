# CharKeeper

A web app for keeping track of fifth edition D&D characters. Plain PHP, HTML, CSS and JavaScript with a MySQL database: no frameworks, no build step and nothing to install with Composer or npm.

- **Accounts.** Each person signs in and sees only their own characters.
- **Character sheet.** Type in ability scores, level and proficiencies. Modifiers, saves, skills, initiative, passive Perception, attack bonuses and spell save DC are worked out for you.
- **Portraits.** Pick from 91 pictures of fantasy characters and creatures for each character, or upload your own picture and crop it to 320 by 320 pixels. Uploads are kept in the database. Only you can see yours, apart from an opponent you fight with that character and the players in a campaign it's in. See [Portrait credits](#portrait-credits).
- **Play controls.** Damage, healing, temporary hit points, hit dice, death saves, spell slots, coins and long rests, all from the sheet.
- **Roll log.** Record attack rolls, damage, saving throws and death saves. Type in what your own dice show, or let CharKeeper roll.
- **Encounters.** Challenge another player and fight it out turn by turn, each on your own device with your own account, with a chat beside the fight. Or play both sides with two of your own characters. The fight ends when one drops to 0 hit points. Attacks, spells and spell slots come from their sheets, and the sheets themselves don't change.
- **Campaigns.** Run a story with other players. Each character joins as a copy, so one character can be in several stories. GM mode opens in its own browser tab, with turn order, hit points, creatures, notes and dice. Players move their icons on a map uploaded in GM mode, which can have fog of war over the parts they haven't explored.
- **Creatures.** Make monsters the way you make characters, with ability scores, attacks, spells and a picture, and use them in any campaign you run.
- **Healing.** Mark a spell as healing, or give a potion its healing dice. Using an item heals you or an ally and takes one off the quantity.
- **Everything else.** Attacks, spells, inventory, features and notes.

## Set up

You need PHP 8.1 or newer with the `pdo_mysql` and `mbstring` extensions, and MySQL 8 or MariaDB. Fog of war on campaign maps also needs the `gd` extension, and everything else works without it.

1. Create a database and a user for it. In the `mysql` client:

   ```sql
   CREATE DATABASE charkeeper CHARACTER SET utf8mb4;
   CREATE USER 'charkeeper'@'localhost' IDENTIFIED BY 'change-me';
   GRANT ALL ON charkeeper.* TO 'charkeeper'@'localhost';
   ```

2. Start CharKeeper on your own computer:

   ```sh
   php -S localhost:8000 -t public
   ```

3. Open http://localhost:8000. With no `config.php` yet, you land on the installer. Enter the database details and choose an admin username and password. It creates the tables and your account, then writes `config.php`.

The installer turns itself off once `config.php` exists, and it never changes a database that already has CharKeeper tables. To reconnect to one, copy `config.example.php` to `config.php` and fill it in. If the web server can't write to the project folder, the installer shows you the file to save yourself.

### On a web server

Point the site's document root at the `public` folder, not at the project folder, so `config.php` and the source can't be requested. Use HTTPS. Run the installer as soon as the files are uploaded, because until then anyone who finds the site could run it. To open or close sign-ups later, change `allow_registration` in `config.php`.

### Updating

Replace the files and keep your `config.php`. If the new version needs different tables, CharKeeper changes them the next time someone opens a page. Your characters are kept, but it's still wise to back up the database first.

### Forgotten password

```sh
php bin/set-password.php your-username
```

The installer makes `config.php` readable only by the web server's user, so on a server you may need `sudo -u www-data` in front of this.

## Rules it follows

A long rest restores all hit dice, as in the 2024 rules. If you play by the 2014 rules, where you get back only half, skip the Long rest button: heal, then use "Restore one" for each hit die and tap the spell slots you regain. A character has one class, so for a multiclass character enter the total level and set the hit die and spell slots yourself.

In an encounter, CharKeeper doesn't limit what fits in a turn, so extra attacks and bonus actions work: act as often as the rules allow, then choose End turn. Upcast damage, conditions and distance are yours to apply. A natural 20 doubles any dice CharKeeper rolls, extra damage included. A spell slot picked with a weapon attack, as for a smite, is only spent on a hit.

### Player versus player

1. Each player needs an account. On the Encounters page, the admin can create invite links. Each link makes one account, works for 7 days, and works even when sign-ups are closed.
2. Send a challenge to the other player's username. They accept it on their own Encounters page and pick their character, and CharKeeper rolls initiative.
3. You can act on your own turn. Between turns you can still chat and enter reactions. Both pages keep themselves up to date.

An undo needs the other player's agreement. CharKeeper rolls the defender's saving throws. For anything else you can type in your own dice, and the log shows both players what was typed in. Hit points can be adjusted by either player at any time, which the log shows too, so it relies on some trust, as at a table.

### Campaigns

Whoever starts a campaign picks one of their characters to be its GM, and a campaign always has at least one. Players are invited by username from GM mode, and join with a copy of a character.

| | Players | Players with GM mode | GMs |
| --- | --- | --- | --- |
| See the scene, party, map and table log, send messages, roll dice | Yes | Yes | Yes |
| Attack, cast spells and use healing items in a fight | On their turn | For whoever's turn it is | For whoever's turn it is |
| Move icons on the map | Their own, on their turn | Any | Any |
| Add, connect and remove maps, change their fog, run fights, give rewards, change hit points, add creatures and objects, write the scene and GM notes | | Yes | Yes |
| Invite and remove players, choose who has GM mode or is a GM | | | Yes |

A player can put their icon on the map at any time. While a fight is on, they can then move it only on their own turn. Without a fight there are no turns, so they can move it freely. CharKeeper doesn't measure distances.

On their turn, a player picks a target and one of their attacks or spells. They can type in what their own dice show, and CharKeeper adds the bonuses, or let CharKeeper roll. It works out the hit against the target's armor class, or the target's saving throw, then takes the damage off and spends the spell slot. It doesn't limit how often someone acts in a turn. For a spell with several targets, cast it once for each, and choose "Already spent" as the slot after the first.

To mark a spell as healing, tick "Heals" on the Edit page and put its dice under "Damage or healing dice". CharKeeper doesn't add the spellcasting modifier to healing, so include it, such as `2d8+3`. In a fight, choosing that spell sets the effect to healing and the target to the caster, and an ally can be picked instead.

An item heals when it has healing dice, such as `2d4+2` for a Potion of Healing. It then has a Use button on the character's sheet, and is on the list with the attacks and spells in a campaign fight. Using it rolls the dice, or takes the total typed in with its bonus, heals the character or an ally, and takes one off the quantity. During a fight, a player can only use items on their character's turn. The GM can give healing dice to items in rewards and chests too. Encounters don't change the sheets, so enter a potion there under "Potions, features and anything else".

Creatures are made on the "Your creatures" page, linked from Campaigns and from GM mode. Adding one to a campaign makes a copy of its sheet, so later edits don't change creatures that are already there, and one creature can be in many campaigns. On a creature's turn, GM mode offers its attacks and spells, and they work the same way as a player's. A quick creature without a sheet has only the basics, so the GM enters the damage it does.

When a fight ends, the GM can give experience, coins and items to the characters who survived it. Experience is split evenly, or everyone gets the full amount. Coins work the same way, and coins that don't split evenly go to the first characters on the list. Each item goes to one survivor or to all of them. A character at 0 hit points still counts as a survivor unless they failed three death saves, and the GM can untick anyone. Rewards go on the campaign's copy of the character and show in the table log.

Creatures can be hidden, which keeps them out of everything players see.

Maps are JPEG, PNG or WebP pictures. The browser shrinks big ones to fit in 2 MB. Each map has its own token size, small, medium or large, chosen when it's uploaded or later in GM mode.

A campaign can have up to 20 maps. GM mode has a button for each one above the map. Stairs, doors and portals connect them: choose where one leads, and CharKeeper puts a matching one on that map to drag into place. They work in both directions, and can also join two places on the same map. Players see the map their own character is on, so the party can split up. They go through with a button under the map, on their own turn during a fight. A door has to be open. Whoever goes through arrives next to the other end, and any fog there is cleared around them. GM mode can send anyone through, or the whole party at once, and can bring someone straight from another map. Players don't see creatures on a map that none of their characters are on, but the table log is shared by everyone.

A map can have fog of war. It's off until someone in GM mode turns it on, or ticks "Start covered in fog" when uploading the map. They then draw on the map to uncover or cover parts of it, or uncover the area around the party with one button. GM mode always shows the whole map, with the fog as a shade. Players get a picture with the covered parts painted over, so opening the picture itself doesn't show more. Creatures and objects in the fog are hidden from players, just like ones the GM hides. Characters always show to players on the same map. Creatures that aren't on the map aren't in the fog, so hide those until you place them.

GM mode can also put objects on the map: treasure chests, doors, traps, barrels, campfires, stairs, portals, signposts and markers. Any of them can hold coins and items. The GM gives those to a character, or splits the coins between the players, and the table log says who got what. Chests and doors can be open or closed. Players see an object's picture and name once it's on the map, unless it's hidden or in the fog. They never see its notes or what's inside. The pictures in `public/assets/objects/` were drawn for CharKeeper.

When someone leaves, or a campaign is deleted, its characters move to their players' own lists with everything they gained.

## Layout

| Folder | What's in it |
| --- | --- |
| `public/` | Pages, CSS and JavaScript. The only folder the web server should see. |
| `src/` | Database, sign-in, game rules and page templates. |
| `sql/` | The database tables, and the upgrades for older databases. |
| `bin/` | Command-line tools. |
| `tests/` | Checks for the game rules: `php tests/run.php` |

## Portrait credits

The portraits in `public/assets/portraits/` are by artists of [The Battle for Wesnoth](https://www.wesnoth.org/), a free fantasy strategy game. They were taken from [version 1.18.8](https://sourceforge.net/projects/wesnoth/files/wesnoth-1.18/wesnoth-1.18.8/), then cropped and resized for CharKeeper. The Wesnoth project doesn't endorse CharKeeper.

| Artist | Portraits | License |
| --- | --- | --- |
| Kathrin Polikeit (Kitty) | Human swordswoman, Human barbarian, Human ranger, Human thief, Human rogue, Human monk, Human cleric, Human mage, Human warlock, Human necromancer, Elf warrior, Elf lord, Elf archer, Elf ranger, Elf druid, Merfolk enchantress, Merfolk guard, Fairy queen, Griffon, Goblin wolf rider, Naga warrior, Mud monster, Ghost, Spectre | GPL 2 or later |
| Emilien Rotival (LordBob) | Human knight, Human fire mage, Desert elf scout, Desert elf hunter, Desert elf guard, Desert elf mystic, Desert elf fire singer, Celestial, Genie | CC BY-SA 4.0 |
| Emilien Rotival (LordBob) | Human paladin, Human duelist, Old human wizard, Orc warrior, Troll warrior, Fairy fire dancer, Treefolk, Lich, Red dragon, Yeti, Young troll, Fire elemental, Wraith | GPL 2 or later |
| Phil Barber (thespaceinvader) | Dwarf fighter, Dwarf lord, Dwarf berserker, Dwarf runesmith, Dwarf explorer, Lizardfolk seer | GPL 2 or later |
| Phil Barber (thespaceinvader) and Christian Sirviö (Girgistian) | Orc chieftain, Orc shaman, Dragonfolk champion, Dragonfolk warrior, Dragonfolk elder, Death knight | GPL 2 or later |
| doofus-01 | Human commander, Human falconer, Serpentfolk blade dancer, Giant spider, Giant ant, Giant beetle, Giant bat, Raven, Giant eagle, Wolf, Dire wolf, Bear, Boar, Crocodile, Horse, Wyvern, Nightmare, Flesh golem, Giant cuttlefish | CC BY-SA 4.0 |
| bera (Bora Orcal) | Goblin spear carrier, Goblin herald | GPL 2 or later |
| Kathrin Polikeit (Kitty) | Elf sorceress | CC BY-SA 4.0 |
| Kathrin Polikeit (Kitty) and Dan Gerhards (beetlenaut) | Human outlaw | GPL 2 or later |
| Marcus Rosén (sleepwalker) | Human alchemist | GPL 2 or later |
| Santiago Iborra (Quellion) | Human swordsman | GPL 2 or later |
| doofus-01 | Giant scorpion, Zombie | GPL 2 or later |
| ZygoUgo | Giant rat | GPL 2 or later |
| Justin Nichols (JustinOperable) | Ogre | GPL 2 or later |
| Chris Wilson (Valkier) | Skeleton, Skeleton archer, Skeleton knight, Ghoul | GPL 2 or later |

[`src/portraits.php`](src/portraits.php) lists the artist, license and original file for every portrait, and CharKeeper shows the same credits on its Portrait credits page. Each image file also carries its artist and license.

These licenses cover the portraits, not CharKeeper's code. If you share the portraits, keep the credits with them. Changed versions have to stay under the same license: [GPL 2 or later](public/assets/portraits/COPYING.txt) or [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/).
