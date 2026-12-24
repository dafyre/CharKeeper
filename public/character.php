<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$user = require_login();
$c = find_character((int) $user['id'], (int) input('id', $_GET));
if ($c === null) {
    fail(404, 'Character not found', 'It may have been deleted, or it belongs to someone else.');
}
if ($c['is_creature']) {
    redirect("edit.php?id={$c['id']}"); // creatures are played in campaigns, not from a sheet
}
$stats = derived_stats($c);
$ownAttacks = own_attacks($c);
$rolls = list_rolls($c['id'], RECENT_ROLLS + 1);
$views = dirname(__DIR__) . '/src/views';

$spellsByLevel = [];
foreach ($c['spells'] as $spell) {
    $spellsByLevel[$spell['level']][] = $spell;
}

page_top($c['name'], $user, ['times.js', 'sheet.js']);
if ($c['campaign_id'] !== null): ?>
<p>Playing in <a href="campaign.php?id=<?= e($c['campaign_id']) ?>"><?= e(campaign_name($c['campaign_id'])) ?></a>. This copy has its own hit points, level and gear.</p>
<?php endif ?>
<div class="title-row sheet-title">
  <?= portrait_html($c['portrait'], $c['name']) ?>
  <div>
    <h1><?= e($c['name']) ?></h1>
    <p class="subtitle"><?= e(trim("Level {$c['level']} {$c['species']} {$c['class']}")) ?><?php
      foreach (['subclass', 'background', 'alignment'] as $field) {
          echo $c[$field] !== '' ? ' · ' . e($c[$field]) : '';
      }
      echo $c['xp'] ? ' · ' . number_format($c['xp']) . ' XP' : '';
    ?></p>
  </div>
  <a class="button" href="edit.php?id=<?= e($c['id']) ?>">Edit</a>
</div>

<section class="panel vitals" id="vitals"<?php if ($c['campaign_id'] !== null): ?> data-shared="<?= e($c['id']) ?>"<?php endif ?> aria-label="Hit points"><?php require "$views/vitals.php" ?></section>
<p id="play-status" class="play-status" role="status"></p>

<dl class="quick">
  <div><dt>Armor class</dt><dd><?= e($c['armor_class']) ?></dd></div>
  <div><dt>Initiative</dt><dd><?= signed($stats['initiative']) ?></dd></div>
  <div><dt>Speed</dt><dd><?= e($c['speed']) ?> <small>ft</small></dd></div>
  <div><dt>Proficiency</dt><dd><?= signed($stats['prof']) ?></dd></div>
  <div><dt>Passive Perception</dt><dd><?= e($stats['passive_perception']) ?></dd></div>
</dl>

<section class="panel roll-panel">
  <h2>Rolls</h2>
  <?php require "$views/roll_form.php" ?>
  <div id="rolls"><?php require "$views/rolls.php" ?></div>
</section>

<div class="sheet">
  <section class="abilities" aria-label="Abilities, saving throws and skills">
  <?php foreach (ABILITIES as $a => $label): $hasSave = in_array($a, $c['saves'], true); ?>
    <div class="panel ability">
      <div class="ability-head">
        <h2><?= $label ?></h2>
        <span class="mod"><?= signed($stats['mods'][$a]) ?></span>
        <span class="score"><?= e($c["score_$a"]) ?></span>
      </div>
      <ul class="checks">
        <li class="save"><span class="mark<?= $hasSave ? ' prof' : '' ?>"></span>Saving throw<?php if ($hasSave): ?><span class="sr"> (proficient)</span><?php endif ?><b><?= signed($stats['saves'][$a]) ?></b></li>
        <?php foreach (SKILLS as $key => [$skill, $ability]): if ($ability !== $a) continue; $rank = $c['skills'][$key] ?? 0; ?>
        <li><span class="mark<?= ['', ' prof', ' expert'][$rank] ?>"></span><?= $skill ?><?php if ($rank): ?><span class="sr"> (<?= $rank === 2 ? 'expertise' : 'proficient' ?>)</span><?php endif ?><b><?= signed($stats['skills'][$key]) ?></b></li>
        <?php endforeach ?>
      </ul>
    </div>
  <?php endforeach ?>
    <p class="key muted"><span class="mark prof"></span>Proficient <span class="mark expert"></span>Expertise</p>
  </section>

  <div class="column">
  <?php if ($ownAttacks): ?>
    <section class="panel">
      <h2>Attacks</h2>
      <table>
        <thead><tr><th>Name</th><th>To hit</th><th>Damage</th></tr></thead>
        <tbody>
        <?php foreach ($ownAttacks as $attack): [$hit, $damage] = attack_line($attack, $stats); ?>
          <tr>
            <td><?= e($attack['name']) ?><?php if ($attack['notes'] !== ''): ?><small><?= e($attack['notes']) ?></small><?php endif ?></td>
            <td><b><?= $hit ?></b></td>
            <td><?= e($damage) ?></td>
          </tr>
        <?php endforeach ?>
        </tbody>
      </table>
    </section>
  <?php endif ?>

  <?php if ($c['spells'] || $c['slots'] || $c['spell_ability']): ?>
    <section class="panel">
      <h2>Spells</h2>
      <?php if ($c['spell_ability']): ?>
      <p>Save DC <b><?= e($stats['spell_dc']) ?></b> · Spell attack <b><?= signed($stats['spell_attack']) ?></b> <span class="muted">(<?= ABILITIES[$c['spell_ability']] ?>)</span></p>
      <?php endif ?>
      <div id="slots"><?php require "$views/slots.php" ?></div>
      <?php foreach ($spellsByLevel as $level => $spells): ?>
      <h3><?= $level ? 'Level ' . e($level) : 'Cantrips' ?></h3>
      <ul class="lines">
        <?php foreach ($spells as $spell): ?>
        <li><?= e($spell['name']) ?><?php if ($spell['prepared'] && $level): ?> <span class="tag">Prepared</span><?php endif ?><?php if ($spell['notes'] !== ''): ?><small><?= e($spell['notes']) ?></small><?php endif ?></li>
        <?php endforeach ?>
      </ul>
      <?php endforeach ?>
    </section>
  <?php endif ?>

    <section class="panel">
      <h2>Inventory</h2>
      <form class="play coins" method="post" action="play.php">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($c['id']) ?>">
        <?php foreach (COINS as $coin => $label): ?>
        <label><?= $label ?><input type="number" name="<?= $coin ?>" value="<?= e($c[$coin]) ?>" min="0" max="99999999" inputmode="numeric" required></label>
        <?php endforeach ?>
        <button name="do" value="coins">Save coins</button>
      </form>
      <?php if ($c['items']): ?>
      <ul class="lines">
        <?php foreach ($c['items'] as $item): ?>
        <li><?= e($item['name']) ?><?= (int) $item['quantity'] !== 1 ? ' <b>× ' . e($item['quantity']) . '</b>' : '' ?><?php if ($item['notes'] !== ''): ?><small><?= e($item['notes']) ?></small><?php endif ?></li>
        <?php endforeach ?>
      </ul>
      <?php endif ?>
    </section>

  <?php foreach (LONG_FIELDS as $field => $label): if ($c[$field] === '') continue; ?>
    <section class="panel">
      <h2><?= $label ?></h2>
      <p class="prose"><?= e($c[$field]) ?></p>
    </section>
  <?php endforeach ?>
  </div>
</div>
<?php
page_bottom();
