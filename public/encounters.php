<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$user = require_login();
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_post();
    try {
        redirect('encounter.php?id=' . start_encounter((int) $user['id'], $_POST));
    } catch (InvalidArgumentException $e) {
        http_response_code(422);
        $error = $e->getMessage();
    }
}

$characters = list_characters((int) $user['id']);
$page = max(1, min(1000000, (int) input('page', $_GET)));
$encounters = list_encounters((int) $user['id'], ENCOUNTERS_PER_PAGE + 1, ($page - 1) * ENCOUNTERS_PER_PAGE);

// Links to this page can suggest both characters, as a rematch does.
$form = $error ? $_POST : $_GET;
$picked = [
    'one' => (int) input('one', $form) ?: (int) ($characters[0]['id'] ?? 0),
    'two' => (int) input('two', $form) ?: (int) ($characters[1]['id'] ?? 0),
];

page_top('Encounters', $user, ['times.js']);
?>
<div class="title-row"><h1>Encounters</h1></div>
<section class="panel">
  <h2>New encounter</h2>
<?php if (count($characters) < 2): ?>
  <p>An encounter needs two characters. <?= $characters ? 'Add one more to start.' : 'Add two to start.' ?></p>
  <a class="button primary" href="edit.php">New character</a>
<?php else: ?>
  <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
  <form method="post" action="encounters.php">
    <?= csrf_field() ?>
    <div class="match-up">
    <?php foreach (['one' => 'First character', 'two' => 'Second character'] as $side => $label): ?>
      <div class="stack">
        <label><?= $label ?>
          <select name="<?= $side ?>">
            <?php foreach ($characters as $c): ?><option value="<?= e($c['id']) ?>"<?= (int) $c['id'] === $picked[$side] ? ' selected' : '' ?>><?= e($c['name']) ?> (<?= e(trim("Level {$c['level']} {$c['class']}")) ?>)</option><?php endforeach ?>
          </select>
        </label>
        <label>Initiative d20<input type="number" name="d20_<?= $side ?>" min="1" max="20" inputmode="numeric" placeholder="Roll for me" value="<?= $error ? e(input("d20_$side")) : '' ?>"></label>
      </div>
    <?php endforeach ?>
    </div>
    <label class="check"><input type="checkbox" name="rested"<?= !$error || isset($_POST['rested']) ? ' checked' : '' ?>> Start fully rested, with all hit points and spell slots</label>
    <p class="muted">The fight uses copies of both characters, so nothing that happens in it changes their sheets.</p>
    <button class="primary">Roll initiative</button>
  </form>
<?php endif ?>
</section>

<?php if ($encounters): ?>
<section class="panel encounter-list">
  <h2>Your encounters</h2>
  <ul class="lines">
  <?php foreach (array_slice($encounters, 0, ENCOUNTERS_PER_PAGE) as $row): $winner = $row['state']['winner']; ?>
    <li class="roll-line">
      <a href="encounter.php?id=<?= e($row['id']) ?>"><?= e($row['name_one']) ?> vs <?= e($row['name_two']) ?></a>
      <span class="muted"><?= $winner === null ? 'Round ' . e($row['state']['round']) . ', in progress' : e([$row['name_one'], $row['name_two']][$winner]) . ' won in round ' . e($row['state']['round']) ?></span>
      <time datetime="<?= gmdate('c', (int) $row['started_at']) ?>"><?= gmdate('M j, H:i', (int) $row['started_at']) ?> UTC</time>
    </li>
  <?php endforeach ?>
  </ul>
</section>
<?php endif ?>
<nav class="pager" aria-label="Pages">
  <?php if ($page > 1): ?><a class="button" href="encounters.php?page=<?= $page - 1 ?>">Newer</a><?php endif ?>
  <?php if (count($encounters) > ENCOUNTERS_PER_PAGE): ?><a class="button" href="encounters.php?page=<?= $page + 1 ?>">Older</a><?php endif ?>
</nav>
<?php
page_bottom();
