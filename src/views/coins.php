<?php // The coins on a character's sheet. ?>
<form class="play coins" method="post" action="play.php">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= e($c['id']) ?>">
  <?php foreach (COINS as $coin => $label): ?>
  <label><?= $label ?><input type="number" name="<?= $coin ?>" value="<?= e($c[$coin]) ?>" min="0" max="<?= MAX_COINS ?>" inputmode="numeric" required></label>
  <input type="hidden" name="was_<?= $coin ?>" value="<?= e($c[$coin]) ?>">
  <?php endforeach ?>
  <button name="do" value="coins">Save coins</button>
</form>
