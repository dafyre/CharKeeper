<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

// Open to everyone, because the licenses ask for credit wherever the portraits are shown.
page_top('Portrait credits', current_user());
?>
<div class="title-row"><h1>Portrait credits</h1></div>
<section class="panel">
  <p>The portraits are by artists of <a href="https://www.wesnoth.org/">The Battle for Wesnoth</a>, a free fantasy strategy game. They come from <a href="<?= e(PORTRAIT_SOURCE) ?>">version 1.18.8</a> and were cropped and resized for CharKeeper.</p>
  <ul class="lines credits">
  <?php foreach (array_merge(...array_values(PORTRAITS)) as $key => $portrait): [$license, $licenseUrl] = PORTRAIT_LICENSES[$portrait['license']]; ?>
    <li>
      <?= portrait_html($key, $portrait['label']) ?>
      <div><b><?= e($portrait['label']) ?></b> by <?= e($portrait['author']) ?>, <a href="<?= e($licenseUrl) ?>"><?= e($license) ?></a><small><?= e($portrait['source']) ?></small></div>
    </li>
  <?php endforeach ?>
  </ul>
</section>
<?php
page_bottom();
