<?php
// Conversation with the local model. $chat: session state, $profile: what would be shared.
$pageTitle = 'Talk with the listener';
$soTab = 'companion';
?>
<?php include __DIR__ . '/_page_top.php'; ?>
<link rel="stylesheet" href="<?= so_asset('css/so-talk.css') ?>">
<section class="tk">
  <h1>Talk with the listener</h1>
  <p class="tk-lead">An AI that listens and helps you take a breath. It is not a psychiatrist or a therapist, and it can be wrong.</p>
  <p class="tk-small">The model runs on KHOTWA's own computer. The conversation is not saved in the database and is forgotten when you erase it or log out.</p>

  <div class="tk-chat" aria-live="polite">
    <p class="tk-bot">I am here to listen. What is on your mind?</p>
    <?php foreach ($chat['history'] as $m): ?><p class="<?= $m['role'] === 'user' ? 'tk-me' : 'tk-bot' ?>" dir="auto" translate="no"><?= nl2br(e($m['content'])) ?></p><?php endforeach; ?>
    <?php if ($chat['last'] !== ''): ?><p class="tk-me" dir="auto" translate="no"><?= nl2br(e($chat['last'])) ?></p><?php endif; ?>
    <?php if ($chat['crisis']): ?>
      <div class="tk-crisis" role="alert"><p><strong>You matter, and you do not have to stay alone with this.</strong></p>
        <p>If you are in danger now, call the SAMU. Stay close to someone you trust and tell them what you are feeling.</p>
        <p><a class="btn btn-primary" href="tel:190">Call 190</a> <a class="btn" href="index.php?action=medical_network">Find a professional</a></p></div>
    <?php elseif ($chat['problem'] === 'offline'): ?>
      <p class="tk-bot">The listener cannot answer right now. You can try again in a few minutes, or talk to a professional.</p>
    <?php elseif ($chat['problem'] === 'blocked'): ?>
      <p class="tk-bot">I cannot answer that here. A doctor or a pharmacist is the right person for this.</p>
    <?php endif; ?>
    <p class="tk-bot tk-wait" hidden>Writing an answer. This can take a minute.</p>
  </div>

  <form method="post" action="index.php?action=so_companion_send" class="tk-write" data-wait><?= csrf_field() ?>
    <label for="tk-msg">Your message</label>
    <textarea id="tk-msg" name="message" dir="auto" rows="3" maxlength="1000" required></textarea>
    <label class="tk-share"><input type="checkbox" name="share" value="1"<?= $chat['share'] ? ' checked' : '' ?><?= $profile ? '' : ' disabled' ?>> <span>Let the listener use my information</span></label>
    <?php if ($profile): ?><details><summary>See exactly what would be shared</summary><pre dir="ltr" translate="no"><?= e(json_encode($profile, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre></details>
    <?php else: ?><p class="tk-small">There is nothing to share yet: take an assessment first.</p><?php endif; ?>
    <button class="btn btn-primary" type="submit">Send</button>
  </form>
  <?php if ($chat['history'] || $chat['last'] !== ''): ?><form method="post" action="index.php?action=so_companion_clear"><?= csrf_field() ?><button class="or-link" type="submit">Erase the conversation</button></form><?php endif; ?>
  <p class="tk-small">In an emergency, call SAMU 190.</p>
</section>
<script src="<?= so_asset('js/so-companion.js') ?>"></script>
<?php include __DIR__ . '/_page_bottom.php'; ?>
