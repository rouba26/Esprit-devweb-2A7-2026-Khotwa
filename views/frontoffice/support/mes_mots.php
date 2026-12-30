<?php
/* M4 · Feature 1: Mes Mots — AI helps you explain yourself in a letter. */
$pageTitle = 'My Words';
$supTab = 'mes_mots';
$pageStyle = 'css/mes-mots.css';
require __DIR__ . '/_top.php';
$config = [
    'aiAvailable' => (bool) $aiAvailable,
    'minQuestions' => (int) $minQuestions,
    'maxQuestions' => (int) $maxQuestions,
    'csrf' => UserController::getCsrfToken(),
    'fallbackQuestions' => array_map('t', $fallbackQuestions),
    'stepUrl' => 'index.php?action=mes_mots_step',
    'draftUrl' => 'index.php?action=mes_mots_draft',
    'strings' => [
        'questionLabel' => t('Question {1} of {2}'),
        'thinking' => t('Thinking…'),
        'drafting' => t('Writing your letter…'),
        'rewriting' => t('Adjusting the tone…'),
        'copied' => t('Letter copied to clipboard.'),
        'copyFail' => t('Could not copy automatically. Select the text and copy it.'),
        'consentRequired' => t('Please tick the consent box before starting with AI.'),
        'needAnswer' => t('Write a short answer, or click Skip to move on.'),
        'emptyLetter' => t('Write or draft a letter first.'),
        'aiFallbackNote' => t('The AI helper is not available right now. You can use the guided form below to write your letter.'),
        'errorGeneric' => t('Something went wrong. You can keep writing directly in the editor below.'),
        'draftGreetingParent' => t('Dear Mom / Dad,'),
        'draftGreetingFriend' => t('Hey,'),
        'draftGreetingProfessional' => t('Hello,'),
        'draftClosing' => t('Thank you for taking the time to read this.'),
    ],
];
?>
<section class="mm-wrap" data-mm>
  <header class="mm-head">
    <h1>My Words</h1>
    <p>When it is hard to say it out loud, answer a few short questions and turn your own words into a letter. Nothing is sent to anyone automatically.</p>
  </header>

  <div class="alert alert-warning mm-sos" data-mm-distress hidden role="alert">
    <p data-mm-distress-text><?= e(SupportSafetyService::distressMessage()) ?></p>
    <p class="mm-sos-links">
      <a class="btn btn-primary" href="tel:190">Call SAMU 190</a>
      <a href="index.php?action=support_calm">Open the calm corner</a>
      <a href="index.php?action=medical_network">Find a professional</a>
    </p>
  </div>

  <p class="alert alert-info mm-status" data-mm-status hidden role="status"></p>

  <!-- Step 1: setup -->
  <section class="mm-card" data-mm-step="setup">
    <h2>1. Who is this letter for?</h2>
    <fieldset class="mm-choices">
      <legend>Recipient</legend>
      <?php $firstR = true; foreach ($recipients as $rk => $rl): ?>
        <label class="mm-choice">
          <input type="radio" name="mm_recipient" value="<?= e($rk) ?>"<?= $firstR ? ' checked' : '' ?>>
          <span><?= e($rl) ?></span>
        </label>
      <?php $firstR = false; endforeach; ?>
    </fieldset>

    <fieldset class="mm-choices">
      <legend>What do you want from them?</legend>
      <?php $firstG = true; foreach ($goals as $gk => $gl): ?>
        <label class="mm-choice">
          <input type="radio" name="mm_goal" value="<?= e($gk) ?>"<?= $firstG ? ' checked' : '' ?>>
          <span><?= e($gl) ?></span>
        </label>
      <?php $firstG = false; endforeach; ?>
    </fieldset>

    <div class="mm-privacy">
      <p><strong>Privacy notice:</strong> your interview answers are <strong>not stored</strong> in the database.
        <?php if (!empty($cloudAiAvailable)): ?>
          When external AI mode is active, your answers are processed after removing names, emails, and phone numbers.
        <?php else: ?>
          Running in <strong>Local mode</strong> (on-server processing — nothing leaves this server).
        <?php endif; ?>
      </p>
      <label class="mm-consent">
        <input type="checkbox" data-mm-consent checked>
        <span>I understand and want to start the guided writing assistant.</span>
      </label>
    </div>

    <div class="mm-actions">
      <button class="btn btn-primary" type="button" data-mm-start>Start guided questions</button>
      <button class="btn mm-btn-soft" type="button" data-mm-use-form>Write without AI</button>
    </div>
  </section>

  <!-- Step 2A: AI interview (one short question at a time) -->
  <section class="mm-card" data-mm-step="interview" hidden>
    <div class="mm-progress">
      <span data-mm-progress-label>Question 1 of <?= (int) $maxQuestions ?></span>
      <button class="mm-link" type="button" data-mm-reset>Change recipient</button>
    </div>
    <h2 class="mm-question" data-mm-question></h2>
    <label for="mm-answer" class="sr-only">Your answer</label>
    <textarea id="mm-answer" rows="4" maxlength="600" data-mm-answer placeholder="Write as little or as much as you want. Avoid real names and phone numbers."></textarea>
    <div class="mm-actions">
      <button class="btn btn-primary" type="button" data-mm-next>Next question</button>
      <button class="btn mm-btn-soft" type="button" data-mm-skip>Skip</button>
      <button class="btn mm-btn-soft" type="button" data-mm-draft-now hidden>Draft my letter</button>
    </div>
    <p class="mm-note">You can skip any question. Your answers are not saved until you choose to save the final letter.</p>
  </section>

  <!-- Step 2B: Fallback plain form (same questions) -->
  <section class="mm-card" data-mm-step="fallback" hidden>
    <div class="mm-progress">
      <span>Guided form</span>
      <button class="mm-link" type="button" data-mm-reset>Change recipient</button>
    </div>
    <p class="mm-note">Answer whichever questions help you (any question can be left blank), then build your editable letter.</p>
    <div class="mm-form-list">
      <?php foreach ($fallbackQuestions as $idx => $fq): ?>
        <div class="mm-field">
          <label for="mm-fq-<?= $idx ?>"><?= e($fq) ?></label>
          <textarea id="mm-fq-<?= $idx ?>" rows="2" maxlength="600" data-mm-fq="<?= $idx ?>"></textarea>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="mm-actions">
      <button class="btn btn-primary" type="button" data-mm-build-fallback>Build my letter</button>
    </div>
  </section>

  <!-- Step 3: editable letter -->
  <section class="mm-card" data-mm-step="editor" hidden>
    <div class="mm-progress">
      <h2>Your editable letter</h2>
      <button class="mm-link" type="button" data-mm-reset>Start over</button>
    </div>
    <p class="mm-note">Edit every word freely. Nothing is sent to anyone automatically: copy it, download it, or save it privately to your account.</p>
    <div class="mm-note" data-mm-emotion hidden role="status"></div>

    <?php if ($aiAvailable): ?>
      <div class="mm-rewrites" aria-label="Adjust the tone">
        <span>Adjust tone:</span>
        <button class="btn mm-btn-soft" type="button" data-mm-rewrite="shorter">Shorter</button>
        <button class="btn mm-btn-soft" type="button" data-mm-rewrite="softer">Softer</button>
        <button class="btn mm-btn-soft" type="button" data-mm-rewrite="direct">More direct</button>
      </div>
    <?php endif; ?>

    <form method="post" action="index.php?action=mes_mots_save" data-mm-save-form>
      <?= csrf_field() ?>
      <input type="hidden" name="recipient_type" value="parent" data-mm-recipient-input>
      <label for="mm-body" class="sr-only">Letter text</label>
      <textarea id="mm-body" name="body" rows="12" maxlength="5000" required data-mm-body></textarea>
      <div class="mm-actions">
        <button class="btn btn-primary" type="submit">Save letter privately</button>
        <button class="btn mm-btn-soft" type="button" data-mm-copy>Copy</button>
        <button class="btn mm-btn-soft" type="button" data-mm-download>Download</button>
      </div>
    </form>
  </section>

  <!-- Saved letters (author only) -->
  <section class="mm-card mm-saved">
    <h2>My saved letters</h2>
    <?php if (!$letters): ?>
      <p class="mm-note">You have not saved any letters yet. Only you can read or delete your saved letters.</p>
    <?php else: ?>
      <ul class="mm-list">
        <?php foreach ($letters as $l): ?>
          <li>
            <div>
              <strong><?= e($l->recipientLabel()) ?></strong>
              <small><?= e(date('j F Y', strtotime($l->getCreatedAt()))) ?></small>
              <p><?= e(mb_strimwidth($l->getBody(), 0, 140, '…')) ?></p>
            </div>
            <div class="mm-list-actions">
              <a class="btn mm-btn-soft" href="index.php?action=mes_mots_view&amp;id=<?= $l->getId() ?>">Open</a>
              <a class="btn mm-btn-soft" href="index.php?action=mes_mots_download&amp;id=<?= $l->getId() ?>">Download</a>
              <form method="post" action="index.php?action=mes_mots_delete" data-confirm="Delete this letter permanently?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $l->getId() ?>">
                <button class="btn mm-btn-danger" type="submit">Delete</button>
              </form>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <script type="application/json" data-mm-config><?= json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</section>
<script defer src="<?= so_asset('js/mes-mots.js') ?>"></script>
<?php require __DIR__ . '/_bottom.php'; ?>
