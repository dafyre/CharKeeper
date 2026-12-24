<?php $messages = list_messages($id); ?>
<section class="panel encounter-chat" id="chat">
  <h2>Chat with <?= e($players[1 - $mine]) ?></h2>
  <?php if ($messages): ?>
  <ol class="chat-log" tabindex="0" aria-label="Messages">
  <?php foreach ($messages as $message): $isMine = (int) $message['side'] === $mine; ?>
    <li<?= $isMine ? ' class="mine"' : '' ?>>
      <span class="chat-from"><?= $isMine ? 'You' : e($players[1 - $mine]) ?> <time datetime="<?= gmdate('c', (int) $message['sent_at']) ?>"><?= gmdate('M j, H:i', (int) $message['sent_at']) ?> UTC</time></span>
      <span class="chat-body"><?= e($message['body']) ?></span>
    </li>
  <?php endforeach ?>
  </ol>
  <?php else: ?>
  <p class="muted">No messages yet.</p>
  <?php endif ?>
  <form class="chat-form" method="post" action="encounter.php?id=<?= e($id) ?>" data-key="chat" data-background>
    <?= csrf_field() ?>
    <input name="message" maxlength="<?= MAX_MESSAGE ?>" autocomplete="off" aria-label="Message" placeholder="Message" required>
    <button name="do" value="say">Send</button>
  </form>
</section>
