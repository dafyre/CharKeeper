<?php
// The whole encounter as this user sees it. When two people play, live.js keeps it up to date.
$actionForm = function (string $key, string $class = '') use ($id, $encounter): void { ?>
<form<?= $class ? " class=\"$class\"" : '' ?> method="post" action="encounter.php?id=<?= e($id) ?>" data-key="<?= $key ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="after" value="<?= e($encounter['last_id']) ?>">
<?php };
?>
<div class="title-row">
  <div>
    <h1><?= e($names[0]) ?> vs <?= e($names[1]) ?></h1>
    <p class="subtitle">Round <?= e($state['round']) ?></p>
  </div>
</div>

<div class="match-up fighters">
<?php foreach ($fighters as $i => $c): $side = $state['sides'][$i]; ?>
  <section class="panel fighter<?= $state['winner'] === null && $state['turn'] === $i ? ' active' : '' ?>">
    <div class="fighter-head">
      <?= portrait_img(fighter_portrait_url($encounter, $i), $c['name']) ?>
      <div>
        <h2><?= e($c['name']) ?></h2>
        <?php if ($mine !== null): ?><p class="player"><?= $i === $mine ? 'You' : e($players[$i]) ?></p><?php endif ?>
        <p class="muted"><?= e(trim("Level {$c['level']} {$c['class']}")) ?> · AC <b><?= e($c['armor_class']) ?></b></p>
      </div>
    </div>
    <div class="hp-numbers">
      <span class="hp-now"><?= e($side['current_hp']) ?></span>
      <span class="hp-max">/ <?= e($side['max_hp']) ?> HP</span>
      <?php if ($side['temp_hp']): ?><span class="hp-temp">+ <?= e($side['temp_hp']) ?> temp</span><?php endif ?>
    </div>
    <progress class="hp" max="<?= e($side['max_hp']) ?>" value="<?= e($side['current_hp']) ?>" aria-label="Hit points"></progress>
    <?php if ($side['slots']): ?>
    <p class="slot-counts muted">Slots left: <?= implode(', ', array_map(fn($level, $slot) => "level $level <b>" . ($slot['total'] - $slot['used']) . '</b>', array_keys($side['slots']), $side['slots'])) ?></p>
    <?php endif ?>
  </section>
<?php endforeach ?>
</div>

<?php if ($mine !== null && $encounter['undo_by'] !== null): ?>
<section class="panel undo-request">
  <?php if ($encounter['undo_by'] === $mine): ?>
  <p>You asked to undo the last action. Waiting for <?= e($players[1 - $mine]) ?> to agree.</p>
  <?php else: ?>
  <p><b><?= e($players[1 - $mine]) ?></b> asks to undo the last action: <?= e(event_message($events[0], $names)) ?></p>
  <?php $actionForm('undo-answer', 'actions') ?>
    <button name="do" value="undo_allow" class="primary">Allow undo</button>
    <button name="do" value="undo_refuse">Refuse</button>
  </form>
  <?php endif ?>
</section>
<?php endif ?>

<?php if ($state['winner'] === null): ?>
  <?php require __DIR__ . '/encounter_turn.php' ?>
<?php else:
    $rematch = $mine === null
        ? ['one' => $fighters[0]['id'], 'two' => $fighters[1]['id']]
        : ['opponent' => $players[1 - $mine], 'character' => $fighters[$mine]['id']];
    ?>
<section class="panel empty">
  <h2><?= e($names[$state['winner']]) ?> wins</h2>
  <p><?= e($names[1 - $state['winner']]) ?> <?= $events[0]['type'] === 'forfeit' ? 'forfeited' : 'dropped to 0 hit points' ?> in round <?= e($state['round']) ?>.</p>
  <a class="button primary" href="encounters.php?<?= e(http_build_query($rematch)) ?>">Rematch</a>
</section>
<?php endif ?>

<div class="<?= $mine === null ? '' : 'log-and-chat' ?>">
<?php if ($mine !== null) require __DIR__ . '/encounter_chat.php' ?>
<section class="panel encounter-log">
  <div class="title-row">
    <h2>What happened</h2>
    <?php if (count($events) > 1 && $encounter['undo_by'] === null): ?>
    <?php $actionForm('undo') ?>
      <button name="do" value="undo"><?= $mine === null ? 'Undo last' : 'Ask to undo last' ?></button>
    </form>
    <?php endif ?>
  </div>
  <ol class="roll-log" reversed>
  <?php foreach ($events as $event): ?>
    <li<?= in_array($event['type'], ['turn', 'start'], true) ? ' class="turn-line"' : '' ?>><?php require __DIR__ . '/encounter_event.php' ?></li>
  <?php endforeach ?>
  </ol>
</section>
</div>

<?php if ($mine !== null && $state['winner'] === null): ?>
<details class="delete-encounter" data-key="leave">
  <summary>Forfeit</summary>
  <?php $actionForm('forfeit') ?>
    <p><?= e($players[1 - $mine]) ?> wins the encounter.</p>
    <button name="do" value="forfeit" class="danger">Forfeit</button>
  </form>
</details>
<?php else: ?>
<details class="delete-encounter" data-key="leave">
  <summary><?= $mine === null ? 'Delete this encounter' : 'Remove from your list' ?></summary>
  <?php $actionForm('delete') ?>
    <p><?= $mine === null ? 'This removes the fight and its log.' : e($players[1 - $mine]) . ' can still see the fight until they remove it too.' ?> Both characters stay as they are.</p>
    <button name="do" value="delete" class="danger"><?= $mine === null ? 'Delete encounter' : 'Remove encounter' ?></button>
  </form>
</details>
<?php endif ?>
