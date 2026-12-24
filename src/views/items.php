<?php
// A character's items. Ones with healing dice have a button to use them.
$targets = array_filter($c['items'], fn($item) => $item['healing'] !== '') ? item_targets($c) : [];
if ($c['items']): ?>
<ul class="lines">
  <?php foreach ($c['items'] as $item): $itemId = (int) $item['id']; ?>
  <li><?= e($item['name']) ?><?= (int) $item['quantity'] !== 1 ? ' <b>× ' . e($item['quantity']) . '</b>' : '' ?><?php if ($item['healing'] !== ''): ?> <span class="tag">Heals <?= e($item['healing']) ?></span><?php endif ?><?php if ($item['notes'] !== ''): ?><small><?= e($item['notes']) ?></small><?php endif ?>
    <?php if ($item['healing'] !== '' && $item['quantity'] > 0): ?>
    <form class="play use-item" method="post" action="play.php" autocomplete="off">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= e($c['id']) ?>">
      <?php if (count($targets) > 1): ?>
      <label>Use on<select name="target" id="item-target-<?= $itemId ?>"><?php foreach ($targets as $targetId => $name): ?><option value="<?= e($targetId) ?>"><?= e($name) ?><?= $targetId === $c['id'] ? ' (self)' : '' ?></option><?php endforeach ?></select></label>
      <?php endif ?>
      <label>Total with bonus<input name="rolled" id="item-rolled-<?= $itemId ?>" maxlength="30" placeholder="Roll for me"></label>
      <button name="do" value="use:<?= $itemId ?>" id="item-use-<?= $itemId ?>">Use<span class="sr"> <?= e($item['name']) ?></span></button>
    </form>
    <?php endif ?>
  </li>
  <?php endforeach ?>
</ul>
<?php endif ?>
