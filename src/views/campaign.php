<?php
// A campaign as a player sees it. live.js keeps it up to date.
require __DIR__ . '/campaign_form.php';
$party = array_filter($fighters, fn($f) => $f['is_character']);
$others = array_filter($fighters, fn($f) => !$f['is_character']);
$scene = function () use ($campaign): void {
    if ($campaign['scene'] === '') {
        return;
    } ?>
<section class="panel">
  <h2>The scene</h2>
  <p class="prose"><?= e($campaign['scene']) ?></p>
</section>
<?php };
?>
<div class="title-row">
  <div>
    <h1><?= e($campaign['name']) ?></h1>
    <?php if ($campaign['description'] !== ''): ?><p class="subtitle"><?= e($campaign['description']) ?></p><?php endif ?>
  </div>
  <?php if ($campaign['gm_mode']): ?><a class="button primary" href="gm.php?id=<?= e($id) ?>" target="_blank">Open GM mode<span class="sr"> (in a new tab)</span></a><?php endif ?>
</div>

<?php if (!$campaign['map']): ?>
<div class="table-top">
<div class="column">
<?php endif ?>
<?php if ($campaign['round']): ?>
<section class="panel<?= $myTurn ? ' undo-request' : '' ?>">
  <div class="title-row turn-head">
    <h2>Round <?= e($campaign['round']) ?>: <?= !isset($fighters[$campaign['turn']]) ? 'the GM’s turn' : ($myTurn ? 'your turn, ' . e($current['name']) : e($current['name']) . '’s turn') ?></h2>
    <?php if ($myTurn): $form('turn') ?>
      <input type="hidden" name="turn" value="<?= e($campaign['turn']) ?>">
      <input type="hidden" name="round" value="<?= e($campaign['round']) ?>">
      <button name="do" value="next" class="primary">End my turn</button>
    </form><?php endif ?>
  </div>
  <ol class="order">
  <?php foreach ($order as $key): if (!isset($fighters[$key])) continue; ?>
    <li<?= $key === $campaign['turn'] ? ' class="now" aria-current="true"' : '' ?>><?= e($fighters[$key]['name']) ?> <span class="muted"><?= e($fighters[$key]['initiative']) ?></span></li>
  <?php endforeach ?>
  </ol>
  <?php if ($myTurn) require __DIR__ . '/campaign_act.php' ?>
</section>
<?php endif ?>
<?php if ($campaign['map']): // it takes most of the width of the screen, above the party and the log
    require __DIR__ . '/campaign_map.php' ?>
<div class="table-top">
<div class="column">
<?php endif ?>
<?php if (!$campaign['map']) $scene() ?>
<section class="panel">
  <h2>The party</h2>
  <ul class="cast">
  <?php foreach ($party as $f): ?>
    <li>
      <?= portrait_img(campaign_portrait_url($f, $id), $f['name']) ?>
      <div>
        <h3><?php if ($f['mine']): ?><a href="character.php?id=<?= e($f['id']) ?>"><?= e($f['name']) ?></a><?php else: ?><?= e($f['name']) ?><?php endif ?><?php if ($f['is_gm']): ?> <span class="tag">GM</span><?php endif ?><?php if ($campaign['map'] && $f['map_id'] !== null && $f['map_id'] !== $campaign['map']['id']): ?> <span class="tag">On another map</span><?php endif ?></h3>
        <p class="muted"><?= $f['mine'] ? 'You' : e($f['username']) ?> · <?= e(trim("Level {$f['level']} {$f['class']}")) ?> · AC <?= e($f['armor_class']) ?></p>
        <p><b><?= e($f['current_hp']) ?></b> / <?= e($f['max_hp']) ?> HP<?= $f['temp_hp'] ? ' + ' . e($f['temp_hp']) . ' temp' : '' ?></p>
        <progress class="hp" max="<?= e($f['max_hp']) ?>" value="<?= e($f['current_hp']) ?>" aria-hidden="true"></progress>
      </div>
    </li>
  <?php endforeach ?>
  </ul>
  <?php if ($others): ?>
  <h3>Also here</h3>
  <ul class="lines">
  <?php foreach ($others as $f): ?><li class="also"><?php if (($picture = campaign_portrait_url($f, $id)) !== null) echo portrait_img($picture, $f['name']) ?><?= e($f['name']) ?> <span class="tag"><?= condition_word($f['current_hp'], $f['max_hp']) ?></span></li><?php endforeach ?>
  </ul>
  <?php endif ?>
</section>
<?php if ($campaign['map']) $scene() // the party goes right beside the log ?>
</div>

<?php require __DIR__ . '/campaign_log.php' ?>
</div>

<details class="campaign-more" data-key="bring">
  <summary>Bring a character</summary>
  <?php if ($characters): $form('bring', 'inline-form') ?>
    <label>Character<select name="character"><?php require __DIR__ . '/character_options.php' ?></select></label>
    <button name="do" value="bring">Bring a copy</button>
  </form>
  <?php else: ?><p><a class="button" href="edit.php">New character</a></p><?php endif ?>
</details>
<details class="campaign-more" data-key="leave">
  <summary>Leave this campaign</summary>
  <?php $form('leave', '', false) ?>
    <p>Your characters from this campaign move to your own list, with everything they’ve gained.</p>
    <button name="do" value="leave" class="danger">Leave campaign</button>
  </form>
</details>
