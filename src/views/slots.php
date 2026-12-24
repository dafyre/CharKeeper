<?php if ($c['slots']): ?>
<ul class="slots">
<?php foreach ($c['slots'] as $level => $slot): $left = $slot['total'] - $slot['used']; ?>
  <li>
    <form class="play" method="post" action="play.php">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= e($c['id']) ?>">
      <input type="hidden" name="level" value="<?= e($level) ?>">
      <span class="pips">
        <span class="pip-label">Level <?= e($level) ?></span>
        <?php for ($i = 1; $i <= $slot['total']; $i++): $on = $i <= $left; ?>
        <button name="do" value="slot:<?= $on ? 1 : -1 ?>" class="pip<?= $on ? ' on' : '' ?>" aria-label="<?= $on ? 'Use' : 'Restore' ?> a level <?= e($level) ?> slot"></button>
        <?php endfor ?>
      </span>
      <span class="muted"><?= e($left) ?> left</span>
    </form>
  </li>
<?php endforeach ?>
</ul>
<?php endif ?>
