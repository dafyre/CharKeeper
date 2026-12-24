<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$user = require_login();
$userId = (int) $user['id'];
$error = null;
$do = input('do');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_post();
    try {
        if ($do === 'start') {
            redirect('encounter.php?id=' . start_encounter($userId, $_POST));
        }
        if ($do === 'accept') {
            redirect('encounter.php?id=' . accept_challenge($userId, $_POST));
        }
        if ($do === 'invite' && $user['is_admin']) {
            $_SESSION['invite_link'] = create_invite();
            redirect('encounters.php#invite');
        }
        flash(match ($do) {
            'challenge' => send_challenge($userId, $_POST),
            'decline'   => decline_challenge($userId, $_POST),
            'withdraw'  => withdraw_challenge($userId, $_POST),
            default     => throw new InvalidArgumentException('CharKeeper doesn’t know that action.'),
        });
        redirect('encounters.php');
    } catch (InvalidArgumentException $e) {
        http_response_code(422);
        $error = $e->getMessage();
    }
}

$characters = list_characters($userId);
$page = max(1, min(1000000, (int) input('page', $_GET)));
$encounters = list_encounters($userId, ENCOUNTERS_PER_PAGE + 1, ($page - 1) * ENCOUNTERS_PER_PAGE);
$challenges = list_challenges($userId);
$views = dirname(__DIR__) . '/src/views';

$characterOptions = function (int $selected) use ($characters): void {
    foreach ($characters as $c) {
        echo '<option value="', e($c['id']), '"', (int) $c['id'] === $selected ? ' selected' : '', '>', e($c['name']), ' (', e(trim("Level {$c['level']} {$c['class']}")), ')</option>';
    }
};

ob_start();
require "$views/encounter_list.php";
$waiting = count_waiting($userId);
$live = live_region(ob_get_clean(), ($waiting ? "($waiting) " : '') . 'Encounters');

// Links to this page can suggest who fights, as a rematch does.
$form = $error ? $_POST : $_GET;
$picked = [
    'one' => (int) input('one', $form) ?: (int) ($characters[0]['id'] ?? 0),
    'two' => (int) input('two', $form) ?: (int) ($characters[1]['id'] ?? 0),
];
$rested = !$error || isset($_POST['rested']);
$inviteLink = $_SESSION['invite_link'] ?? null;
unset($_SESSION['invite_link']);

page_top('Encounters', $user, ['times.js', 'live.js']);
?>
<div class="title-row"><h1>Encounters</h1></div>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif ?>
<p id="live-status" class="play-status" role="status"></p>
<?= $live ?>

<div class="encounter-setup">
<section class="panel">
  <h2>Challenge another player</h2>
<?php if (!$characters): ?>
  <p>You need a character to fight with.</p>
  <a class="button primary" href="edit.php">New character</a>
<?php else: ?>
  <p class="muted">You each play your own character on your own device. Your opponent sees your character’s name, portrait, level, AC, hit points and spell slots.</p>
  <form method="post" action="encounters.php" class="stack">
    <?= csrf_field() ?>
    <label>Their username<input name="opponent" maxlength="32" autocomplete="off" autocapitalize="none" required value="<?= e(input('opponent', $form)) ?>"></label>
    <label>Your character<select name="character"><?php $characterOptions((int) input('character', $form)) ?></select></label>
    <label class="check"><input type="checkbox" name="rested"<?= $rested ? ' checked' : '' ?>> Both start fully rested, with all hit points and spell slots</label>
    <div><button name="do" value="challenge" class="primary">Send challenge</button></div>
  </form>
<?php endif ?>
</section>

<section class="panel">
  <h2>Play both sides yourself</h2>
<?php if (count($characters) < 2): ?>
  <p>This needs two characters of your own. <?= $characters ? 'Add one more to start.' : 'Add two to start.' ?></p>
  <a class="button" href="edit.php">New character</a>
<?php else: ?>
  <form method="post" action="encounters.php">
    <?= csrf_field() ?>
    <div class="match-up">
    <?php foreach (['one' => 'First character', 'two' => 'Second character'] as $side => $label): ?>
      <div class="stack">
        <label><?= $label ?><select name="<?= $side ?>"><?php $characterOptions($picked[$side]) ?></select></label>
        <label>Initiative d20<input type="number" name="d20_<?= $side ?>" min="1" max="20" inputmode="numeric" placeholder="Roll for me" value="<?= $error ? e(input("d20_$side")) : '' ?>"></label>
      </div>
    <?php endforeach ?>
    </div>
    <label class="check"><input type="checkbox" name="rested"<?= $rested ? ' checked' : '' ?>> Start fully rested, with all hit points and spell slots</label>
    <button name="do" value="start">Roll initiative</button>
  </form>
<?php endif ?>
</section>
</div>
<p class="muted">Encounters use copies of the characters, so nothing that happens in one changes a sheet.</p>

<?php if ($user['is_admin']): ?>
<section class="panel" id="invite">
  <h2>Invite a player</h2>
  <?php if ($inviteLink): ?>
  <label>Send them this link<input readonly value="<?= e($inviteLink) ?>"></label>
  <p class="muted roll-hint">It makes one account and works for <?= INVITE_DAYS ?> days. CharKeeper won’t show it again.</p>
  <?php else: ?>
  <p>Players need their own account here. An invite link lets one person create one<?= config('allow_registration') ? '' : ', even though sign-ups are closed' ?>.</p>
  <?php endif ?>
  <form method="post" action="encounters.php">
    <?= csrf_field() ?>
    <button name="do" value="invite"><?= $inviteLink ? 'Create another link' : 'Create invite link' ?></button>
  </form>
</section>
<?php endif ?>
<?php
page_bottom();
