<?php
// Starts a form that live.js sends in the background. $key names it, so what's typed survives a redraw.
$form = function (string $key, string $class = '', bool $background = true) use ($id, $page): void { ?>
<form<?= $class ? " class=\"$class\"" : '' ?> method="post" action="<?= $page ?>?id=<?= e($id) ?>" data-key="<?= e($key) ?>" autocomplete="off"<?= $background ? ' data-background' : '' ?>>
  <?= csrf_field() ?>
<?php };
