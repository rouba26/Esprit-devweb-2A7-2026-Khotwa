<?php
// Free talk before the questionnaire. $talk comes from TalkController.
$pageTitle = 'Tell it in your own words';
$soScene = 'table';
$said = $talk['said'];
$found = $talk['themes'] || $talk['topics'];
?>
<?php include __DIR__ . '/_page_top.php'; ?>
<link rel="stylesheet" href="<?= so_asset('css/so-talk.css') ?>">
<section class="tk">
  <h1>Tell it in your own words</h1>
  <p class="tk-lead">Write in French, Arabic, English or Tunisian, as you would to someone you trust. This step is optional.</p>
  <p class="tk-small">What you write is read by a program on KHOTWA's own computer. It is not saved: only the themes you confirm are kept with your assessment.</p>

  <div class="tk-chat" aria-live="polite">
    <p class="tk-bot">How have things been for you lately?</p>
    <?php foreach ($said as $line): ?><p class="tk-me" dir="auto" translate="no"><?= nl2br(e($line)) ?></p><?php endforeach; ?>
    <?php if ($talk['crisis']): ?>
      <div class="tk-crisis" role="alert"><p><strong>You matter, and you do not have to stay alone with this.</strong></p>
        <p>If you are in danger now, call the SAMU. Stay close to someone you trust and tell them what you are feeling.</p>
        <p><a class="btn btn-primary" href="tel:190">Call 190</a> <a class="btn" href="index.php?action=medical_network">Find a professional</a></p></div>
    <?php elseif ($talk['offline']): ?>
      <p class="tk-bot">I cannot read your message right now. You can choose the themes yourself below, or go straight to the questionnaire.</p>
    <?php elseif ($said && $found): ?>
      <p class="tk-bot">Thank you for telling me. Here is what I noticed. Keep only what is true for you.</p>
      <?php if (in_array('smoke', $talk['topics'], true) || in_array('usage', $talk['topics'], true)): ?><p class="tk-bot">You did not say what it is about. You can tick it below.</p><?php endif; ?>
    <?php elseif ($said): ?>
      <p class="tk-bot">I did not recognise a theme. You can tell me a little more, or choose below.</p>
    <?php endif; ?>
  </div>

  <form method="post" action="index.php?action=so_talk_send" class="tk-write"><?= csrf_field() ?>
    <label for="tk-msg">Your message</label>
    <textarea id="tk-msg" name="message" dir="auto" rows="4" maxlength="1500" required></textarea>
    <button class="btn btn-primary" type="submit">Send</button>
  </form>

  <?php if ($said): ?>
  <form method="post" action="index.php?action=so_talk_confirm" class="tk-confirm"><?= csrf_field() ?>
    <h2>Is this about you?</h2>
    <fieldset><legend>Themes</legend><div class="tk-chips">
      <?php foreach (TalkController::THEMES as $code => $label): ?><label><input type="checkbox" name="themes[]" value="<?= e($code) ?>"<?= in_array($code, $talk['themes'], true) ? ' checked' : '' ?>><span><?= e($label) ?></span></label><?php endforeach; ?></div></fieldset>
    <fieldset><legend>What it is about</legend><div class="tk-chips">
      <?php foreach (TalkController::TOPICS as $code => $label): ?><label><input type="checkbox" name="topics[]" value="<?= e($code) ?>"<?= in_array($code, $talk['topics'], true) ? ' checked' : '' ?>><span><?= e($label) ?></span></label><?php endforeach; ?></div></fieldset>
    <label for="tk-mode">Questionnaire</label>
    <select id="tk-mode" name="mode"><?php foreach (array_reverse(SO_MODES, true) as $code => $label): ?><option value="<?= e($code) ?>"><?= e($label) ?></option><?php endforeach; ?></select>
    <p class="tk-small">You will still answer every question yourself. These themes can only add up to three questions at the end.</p>
    <button class="btn btn-primary btn-lg" type="submit">Confirm and start the questions</button>
  </form>
  <form method="post" action="index.php?action=so_talk_clear"><?= csrf_field() ?><button class="or-link" type="submit">Erase what I wrote</button></form>
  <?php endif; ?>
  <p><a class="or-link" href="index.php?action=so_companion">Talk with the listener</a></p>
  <p><a class="or-link" href="index.php?action=so_intro">Go straight to the questionnaire</a></p>
</section>
<?php include __DIR__ . '/_page_bottom.php'; ?>
