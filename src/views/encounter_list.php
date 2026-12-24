<?php
// Challenges and encounters. live.js keeps this up to date.
$button = function (array $h, string $do, string $label): void { ?>
  <form method="post" action="encounters.php">
    <?= csrf_field() ?>
    <input type="hidden" name="challenge" value="<?= e($h['id']) ?>">
    <button name="do" value="<?= $do ?>"><?= $label ?></button>
  </form>
<?php };
foreach ($challenges as $h):
    $fighter = e($h['name']) . ' (' . e(trim("Level {$h['level']} {$h['class']}")) . ')';
    $terms = $h['rested'] ? 'Both start fully rested.' : 'Both start with the hit points and spell slots on their sheets.';
    if ((int) $h['challenger_id'] !== $userId): ?>
<section class="panel challenge incoming">
  <h2><?= e($h['challenger']) ?> challenges you</h2>
  <p>They’re bringing <?= $fighter ?>. <?= $terms ?></p>
  <?php if ($characters): ?>
  <form method="post" action="encounters.php" class="stack" data-key="accept-<?= e($h['id']) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="challenge" value="<?= e($h['id']) ?>">
    <label>Fight with<select name="character"><?php $characterOptions(0) ?></select></label>
    <div><button name="do" value="accept" class="primary">Accept and roll initiative</button></div>
  </form>
  <?php else: ?>
  <p><a class="button primary" href="edit.php">Create a character to accept</a></p>
  <?php endif ?>
  <?php $button($h, 'decline', 'Decline') ?>
</section>
    <?php else: ?>
<section class="panel challenge">
  <p><?= $h['declined'] ? e($h['opponent']) . ' declined your challenge.' : 'Waiting for ' . e($h['opponent']) . ' to answer your challenge.' ?> You’re bringing <?= $fighter ?>.</p>
  <?php $button($h, 'withdraw', $h['declined'] ? 'Dismiss' : 'Withdraw') ?>
</section>
    <?php endif;
endforeach;

if ($encounters): ?>
<section class="panel">
  <h2>Your encounters</h2>
  <ul class="lines">
  <?php foreach (array_slice($encounters, 0, ENCOUNTERS_PER_PAGE) as $row):
      ['round' => $round, 'winner' => $winner] = $row['state'];
      $myMove = $row['waiting_for'] !== null && (int) $row['waiting_for'] === $userId;
      ?>
    <li class="roll-line">
      <a href="encounter.php?id=<?= e($row['id']) ?>"><?= e($row['name_one']) ?> vs <?= e($row['name_two']) ?></a>
      <?php if ($row['is_pvp']): ?><span class="tag">against <?= e($row['other_player']) ?></span><?php endif ?>
      <?php if ($myMove): ?><span class="outcome"><?= $row['undo_by'] !== null ? 'Undo requested' : 'Your turn' ?></span><?php endif ?>
      <span class="muted"><?= $winner === null
          ? 'Round ' . e($round) . ($myMove ? '' : ($row['is_pvp'] ? ', waiting for ' . e($row['other_player']) : ', in progress'))
          : e([$row['name_one'], $row['name_two']][$winner]) . ' won in round ' . e($round) ?></span>
      <time datetime="<?= gmdate('c', (int) $row['started_at']) ?>"><?= gmdate('M j, H:i', (int) $row['started_at']) ?> UTC</time>
    </li>
  <?php endforeach ?>
  </ul>
</section>
<?php endif ?>
<?php if ($page > 1 || count($encounters) > ENCOUNTERS_PER_PAGE): ?>
<nav class="pager" aria-label="Pages">
  <?php if ($page > 1): ?><a class="button" href="encounters.php?page=<?= $page - 1 ?>">Newer</a><?php endif ?>
  <?php if (count($encounters) > ENCOUNTERS_PER_PAGE): ?><a class="button" href="encounters.php?page=<?= $page + 1 ?>">Older</a><?php endif ?>
</nav>
<?php endif ?>
