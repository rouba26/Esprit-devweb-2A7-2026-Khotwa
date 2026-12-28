  <aside class="or-slip sup-sos" aria-label="Emergency">
    <p>This room does not replace medical advice. In an emergency, call <a href="tel:190">190</a>.</p>
    <?php if (($supTab ?? '') !== 'calm'): ?><a class="or-link" href="index.php?action=support_calm">I need a calm moment</a><?php endif; ?>
  </aside>
</main>
<?php if (!empty($_SESSION['user_id'])): ?>
<link rel="stylesheet" href="<?= so_asset('css/support-guide.css') ?>">
<div class="sg-wrap" data-sg data-url="index.php?action=support_guide_chat" data-tab="<?= e($supTab ?? 'space') ?>" data-csrf="<?= e(UserController::getCsrfToken()) ?>">
  <div class="sg-panel" data-sg-panel hidden role="dialog" aria-label="Companion guide">
    <div class="sg-head">
      <div>
        <strong>Companion guide</strong>
        <small>Support assistant</small>
      </div>
      <button class="sg-close" type="button" data-sg-close aria-label="Close">&times;</button>
    </div>
    <div class="sg-body" data-sg-body>
      <p class="sg-privacy">Automated guide — not a therapist. Please avoid sharing real names or phone numbers. Conversations are not saved.</p>
      <div class="sg-msg is-bot">Hi! Tell me how you feel or ask how this space can help you today.</div>
    </div>
    <div class="sg-chips" data-sg-chips>
      <button class="sg-chip" type="button" data-sg-chip>How can this space help me?</button>
      <button class="sg-chip" type="button" data-sg-chip>I am feeling overwhelmed right now</button>
      <button class="sg-chip" type="button" data-sg-chip>How do I stay anonymous?</button>
      <button class="sg-chip" type="button" data-sg-chip>I want to tell my parents</button>
    </div>
    <form class="sg-form" data-sg-form>
      <label class="sr-only" for="sg-input">Your message</label>
      <input class="sg-input" id="sg-input" data-sg-input type="text" maxlength="400" autocomplete="off" placeholder="Ask or share how you feel…">
      <button class="sg-send" type="submit" data-sg-send>Send</button>
    </form>
  </div>
  <button class="sg-fab" type="button" data-sg-toggle aria-expanded="false">
    <span class="sg-dot" aria-hidden="true"></span>
    <span>Ask the guide</span>
  </button>
</div>
<script defer src="<?= so_asset('js/support-guide.js') ?>"></script>
<?php endif; ?>
<?php $hideCompanionWidget = true; require_once FRONT_INC . 'public_footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
<script src="js/home-template.js?v=58"></script>
<script src="<?= so_asset('js/support.js') ?>"></script>
<script src="<?= so_asset('js/khotwa-places.js') ?>"></script>
</body>
</html>
