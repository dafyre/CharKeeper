<?php $gmView = $page === 'gm.php'; $log = list_campaign_log($id, $gmView); ?>
<section class="panel campaign-log">
  <h2>Table log</h2>
  <?php if ($log): ?>
  <ol class="chat-log" tabindex="0" aria-label="Messages and rolls">
  <?php foreach ($log as $line): $said = $line['user_id'] !== null; ?>
    <li<?= $said ? ($line['user_id'] === $userId ? ' class="mine"' : '') : ' class="note"' ?>>
      <span class="chat-from"><?= $said ? ($line['user_id'] === $userId ? 'You' : e($line['username'])) : '' ?> <time datetime="<?= gmdate('c', $line['sent_at']) ?>"><?= gmdate('M j, H:i', $line['sent_at']) ?> UTC</time><?= $line['gm_only'] ? ' · GM only' : '' ?></span>
      <span class="chat-body"><?= e($line['body']) ?></span>
    </li>
  <?php endforeach ?>
  </ol>
  <?php else: ?>
  <p class="muted">Messages, rolls and turns show up here for everyone.</p>
  <?php endif ?>
  <?php $form('chat', 'chat-form') ?>
    <input name="message" maxlength="<?= MAX_MESSAGE ?>" aria-label="Message" placeholder="Message everyone" required>
    <button name="do" value="say">Send</button>
  </form>
  <?php $form('dice', 'dice-form') ?>
    <label>Dice<input name="dice" maxlength="30" placeholder="1d20+5" required></label>
    <label>What for<input name="label" maxlength="80" placeholder="Optional"></label>
    <button name="do" value="roll">Roll</button>
    <?php if ($gmView): ?><label class="check"><input type="checkbox" name="secret"> Only show it in GM mode</label><?php endif ?>
  </form>
</section>
