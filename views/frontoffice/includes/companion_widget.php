<?php
// Global floating AI companion bubble (shown on all frontoffice pages).
// Uses the local Docker Qwen model via index.php?action=so_companion_api.
$cwUid = !empty($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
$cwGreeting = CompanionController::greeting();
$cwCsrf = UserController::getCsrfToken();
?>
<link rel="stylesheet" href="<?= so_asset('css/khotwa-companion-widget.css') ?>">

<div class="kcw-root" id="kcw-root"
     data-uid="<?= $cwUid ?>"
     data-csrf="<?= e($cwCsrf) ?>"
     data-greeting="<?= e($cwGreeting) ?>"
     data-endpoint="index.php?action=so_companion_api"
     data-clear="index.php?action=so_companion_api_clear">

  <button type="button" class="kcw-bubble" id="kcw-toggle" aria-expanded="false" aria-controls="kcw-panel" aria-label="Open SELYA, personal AI companion">
    <span class="kcw-bubble-pulse" aria-hidden="true"></span>
    <svg class="kcw-bubble-icon" viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
      <circle cx="9" cy="10" r="1" fill="currentColor"></circle>
      <circle cx="12" cy="10" r="1" fill="currentColor"></circle>
      <circle cx="15" cy="10" r="1" fill="currentColor"></circle>
    </svg>
    <span class="kcw-bubble-label" translate="no">SELYA</span>
  </button>

  <section class="kcw-panel" id="kcw-panel" role="dialog" aria-modal="false" aria-labelledby="kcw-title" hidden>
    <header class="kcw-head">
      <div class="kcw-head-info">
        <div class="kcw-avatar" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 3a6 6 0 0 0-6 6v2a6 6 0 0 0 12 0V9a6 6 0 0 0-6-6Z"></path>
            <path d="M9 10h.01"></path>
            <path d="M15 10h.01"></path>
            <path d="M9.5 13.5a3.5 3.5 0 0 0 5 0"></path>
            <path d="M5 20a7 7 0 0 1 14 0"></path>
          </svg>
          <span class="kcw-status-dot" aria-hidden="true"></span>
        </div>
        <div class="kcw-head-text" translate="no">
          <h2 id="kcw-title">SELYA</h2>
        </div>
      </div>
      <div class="kcw-head-actions">
        <button type="button" class="kcw-icon-btn" id="kcw-size" title="Expand chat" aria-label="Expand chat">
          <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="15 3 21 3 21 9"></polyline>
            <polyline points="9 21 3 21 3 15"></polyline>
            <line x1="21" y1="3" x2="14" y2="10"></line>
            <line x1="3" y1="21" x2="10" y2="14"></line>
          </svg>
        </button>
        <button type="button" class="kcw-icon-btn" id="kcw-reset" title="New conversation" aria-label="New conversation">
          <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="1 4 1 10 7 10"></polyline>
            <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
          </svg>
        </button>
        <button type="button" class="kcw-icon-btn" id="kcw-close" title="Close chat" aria-label="Close chat">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
      </div>
    </header>

    <div class="kcw-messages" id="kcw-messages" role="log" aria-live="polite" aria-relevant="additions" translate="no"></div>

    <div class="kcw-chips" id="kcw-chips" aria-label="Quick prompts">
      <button type="button" data-prompt="How am I doing based on my past assessments?">My assessments</button>
      <button type="button" data-prompt="Can you guide me on how to use the modules of this website?">Guide me</button>
      <button type="button" data-prompt="I am feeling stressed today. Can we talk?">I feel stressed</button>
    </div>

    <form class="kcw-form" id="kcw-form" autocomplete="off">
      <label class="sr-only" for="kcw-input">Write your message</label>
      <textarea id="kcw-input" rows="1" maxlength="1000" placeholder="Share how you feel or ask about KHOTWA…" dir="auto"></textarea>
      <button type="submit" class="kcw-send" id="kcw-send" aria-label="Send message">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="22" y1="2" x2="11" y2="13"></line>
          <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
        </svg>
      </button>
    </form>

    <footer class="kcw-foot" translate="no">
      <span>Confidential · Only your own data</span>
      <a href="tel:190">Emergency: <strong>190</strong></a>
    </footer>
  </section>
</div>

<script defer src="<?= so_asset('js/khotwa-companion-widget.js') ?>"></script>
