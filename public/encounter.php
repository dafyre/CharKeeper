<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$user = require_login();
$id = (int) input('id', $_GET);
$missing = fn() => fail(404, 'Encounter not found', 'It may have been deleted, or it belongs to someone else.');
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_post();
    if (input('do') === 'delete') {
        query('DELETE FROM encounters WHERE id = ? AND user_id = ?', [$id, $user['id']]);
        flash('Encounter deleted.');
        redirect('encounters.php');
    }
    try {
        $message = encounter_action((int) $user['id'], $id, $_POST);
        if ($message === null) {
            $missing();
        }
        flash($message);
        redirect("encounter.php?id=$id");
    } catch (InvalidArgumentException $e) {
        http_response_code(422);
        $error = $e->getMessage();
    }
}

$encounter = find_encounter((int) $user['id'], $id) ?? $missing();
['fighters' => $fighters, 'state' => $state, 'events' => $events] = $encounter;
$names = array_column($fighters, 'name');
$views = dirname(__DIR__) . '/src/views';

page_top("$names[0] vs $names[1]", $user);
?>
<div class="title-row">
  <div>
    <h1><?= e($names[0]) ?> vs <?= e($names[1]) ?></h1>
    <p class="subtitle">Round <?= e($state['round']) ?></p>
  </div>
</div>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>

<div class="match-up fighters">
<?php foreach ($fighters as $i => $c): $side = $state['sides'][$i]; ?>
  <section class="panel fighter<?= $state['winner'] === null && $state['turn'] === $i ? ' active' : '' ?>">
    <div class="fighter-head">
      <?= portrait_html($c['portrait'] ?? '', $c['name']) /* encounters from before portraits have none */ ?>
      <div>
        <h2><?= e($c['name']) ?></h2>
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

<?php if ($state['winner'] === null): ?>
  <?php require "$views/encounter_turn.php" ?>
<?php else: ?>
<section class="panel empty">
  <h2><?= e($names[$state['winner']]) ?> wins</h2>
  <p><?= e($names[1 - $state['winner']]) ?> dropped to 0 hit points in round <?= e($state['round']) ?>.</p>
  <a class="button primary" href="encounters.php?one=<?= e($fighters[0]['id']) ?>&amp;two=<?= e($fighters[1]['id']) ?>">Rematch</a>
</section>
<?php endif ?>

<section class="panel encounter-log">
  <div class="title-row">
    <h2>What happened</h2>
    <?php if (count($events) > 1): ?>
    <form method="post" action="encounter.php?id=<?= e($id) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="after" value="<?= e($encounter['last_id']) ?>">
      <button name="do" value="undo">Undo last</button>
    </form>
    <?php endif ?>
  </div>
  <ol class="roll-log" reversed>
  <?php foreach ($events as $event): ?>
    <li<?= in_array($event['type'], ['turn', 'start'], true) ? ' class="turn-line"' : '' ?>><?php require "$views/encounter_event.php" ?></li>
  <?php endforeach ?>
  </ol>
</section>

<details class="delete-encounter">
  <summary>Delete this encounter</summary>
  <form method="post" action="encounter.php?id=<?= e($id) ?>">
    <?= csrf_field() ?>
    <p>This removes the fight and its log. Both characters stay as they are.</p>
    <button name="do" value="delete" class="danger">Delete encounter</button>
  </form>
</details>
<?php
page_bottom();
