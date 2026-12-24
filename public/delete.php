<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$user = require_login();
$id = (int) input('id', $_GET);
$c = find_character((int) $user['id'], $id);
if ($c === null) {
    fail(404, 'Character not found', 'It may have been deleted, or it belongs to someone else.');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_post();
    $back = $c['campaign_id'] === null ? ($c['is_creature'] ? 'creatures.php' : 'index.php') : "campaign.php?id={$c['campaign_id']}";
    try {
        delete_character((int) $user['id'], $id);
        flash($c['name'] . ' was deleted.');
    } catch (InvalidArgumentException $e) {
        flash($e->getMessage());
    }
    redirect($back);
}

page_top('Delete ' . $c['name'], $user);
?>
<div class="narrow panel">
  <h1>Delete <?= e($c['name']) ?>?</h1>
  <p>This removes the <?= $c['is_creature'] ? 'creature' : 'character' ?> and everything on the sheet. It can’t be undone.<?= $c['is_creature'] ? ' Copies already in your campaigns stay there.' : '' ?></p>
  <?php if ($c['campaign_id'] !== null): ?><p>This is the copy that plays in <?= e(campaign_name($c['campaign_id'])) ?>. Your own character stays as it is.</p><?php endif ?>
  <form method="post" class="actions">
    <?= csrf_field() ?>
    <button class="danger">Delete <?= $c['is_creature'] ? 'creature' : 'character' ?></button>
    <a class="button" href="<?= $c['is_creature'] ? 'creatures.php' : 'character.php?id=' . e($id) ?>">Keep</a>
  </form>
</div>
<?php
page_bottom();
