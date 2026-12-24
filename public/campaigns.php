<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$user = require_login();
$userId = (int) $user['id'];
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_post();
    try {
        $id = create_campaign($userId, $_POST);
        flash('Campaign started. Invite players from GM mode.');
        redirect("campaign.php?id=$id");
    } catch (InvalidArgumentException $e) {
        http_response_code(422);
        $error = $e->getMessage();
    }
}
$campaigns = list_campaigns($userId);
$characters = list_characters($userId);
$views = dirname(__DIR__) . '/src/views';

page_top('Campaigns', $user);
?>
<div class="title-row"><h1>Campaigns</h1><a class="button" href="creatures.php">Your creatures</a></div>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
<div class="campaign-list">
<?php foreach ($campaigns as $g): ?>
<section class="panel<?= $g['joined'] ? '' : ' invited' ?>">
  <?php if (!$g['joined']): ?><p class="outcome">You’re invited</p><?php endif ?>
  <h2><?php if ($g['joined']): ?><a href="campaign.php?id=<?= e($g['id']) ?>"><?= e($g['name']) ?></a><?php else: ?><?= e($g['name']) ?><?php endif ?></h2>
  <?php if ($g['description'] !== ''): ?><p class="prose"><?= e($g['description']) ?></p><?php endif ?>
  <ul class="lines">
  <?php foreach ($g['cast'] as $c): ?>
    <li><?php if ($c['user_id'] === $userId): ?><a href="character.php?id=<?= e($c['id']) ?>"><?= e($c['name']) ?></a><?php else: ?><?= e($c['name']) ?> <span class="muted">(<?= e($c['username']) ?>)</span><?php endif ?><?php if ($c['is_gm']): ?> <span class="tag">GM</span><?php endif ?></li>
  <?php endforeach ?>
  </ul>
  <?php if ($g['joined']): ?>
  <div class="actions">
    <a class="button primary" href="campaign.php?id=<?= e($g['id']) ?>">Open</a>
    <?php if ($g['is_gm'] || $g['gm_mode']): ?><a class="button" href="gm.php?id=<?= e($g['id']) ?>" target="_blank">GM mode<span class="sr"> (opens in a new tab)</span></a><?php endif ?>
  </div>
  <?php else: ?>
  <form method="post" action="campaign.php?id=<?= e($g['id']) ?>" class="stack">
    <?= csrf_field() ?>
    <label>Play as<select name="character"><?php require "$views/character_options.php" ?><option value="">Choose a character later</option></select></label>
    <div class="actions"><button name="do" value="join" class="primary">Join</button><button name="do" value="decline">Decline</button></div>
  </form>
  <?php endif ?>
</section>
<?php endforeach ?>

<section class="panel">
  <h2>Start a campaign</h2>
<?php if (!$characters): ?>
  <p>Every campaign needs a character who is the GM. Make one first. It can be as simple as a name.</p>
  <a class="button primary" href="edit.php">New character</a>
<?php else: ?>
  <form method="post" action="campaigns.php" class="stack">
    <?= csrf_field() ?>
    <label>Name<input name="name" maxlength="80" required value="<?= e(input('name')) ?>"></label>
    <label>What it’s about (optional)<textarea name="description" rows="3" maxlength="500">
<?= e(input('description')) ?></textarea></label>
    <label>Your character who is the GM<select name="character"><?php require "$views/character_options.php" ?></select></label>
    <div><button class="primary">Start campaign</button></div>
  </form>
<?php endif ?>
</section>
</div>
<p class="muted">Characters join a campaign as copies with their own hit points, level and gear, so one character can be in several stories.</p>
<?php
page_bottom();
