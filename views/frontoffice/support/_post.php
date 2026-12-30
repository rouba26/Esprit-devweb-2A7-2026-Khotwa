<?php
/* Partial: one message or reply. Expects $p, $group, $me, $isAdmin, $isReply, $adminForm, $reactions, $page. */
$mine   = $p->getUserId() === $me;
$anon   = $p->getAnonyme() === 1;
$name   = $p->getAuthorName();
$masked = $p->getStatut() === 'masque';
$hidden = $masked && !$isAdmin;
$isPro  = !$anon && $p->getAuthorRole() === 'professional' && $p->getAuthorValide() === 1;
$isAnim = !$anon && $group->getAnimateurId() !== null && $p->getUserId() === $group->getAnimateurId();
$canWrite = $group->isActive();
$who = $anon ? 'Anonymous member' : (string) ($name ?? '');
$initial = $anon ? '?' : mb_strtoupper(mb_substr($who, 0, 1));
$rx = $reactions[$p->getId()] ?? [];
$rxLabels = ['relate' => 'I relate', 'strength' => 'Sending strength', 'proud' => 'Proud of you'];
$rxIcons = [
    'relate'   => '<path d="M12 20s-7-4.3-7-9.5A3.8 3.8 0 0 1 12 8a3.8 3.8 0 0 1 7 2.5C19 15.7 12 20 12 20z"/>',
    'strength' => '<path d="M7 11V7.5a1.5 1.5 0 0 1 3 0V11M10 10V6a1.5 1.5 0 0 1 3 0v5M13 10.5V7a1.5 1.5 0 0 1 3 0v6c0 3.5-2 6-5.5 6S6 17 6 14v-2a1.5 1.5 0 0 1 1-1.4"/>',
    'proud'    => '<path d="M12 3.5l2.5 5 5.5.8-4 3.9.9 5.5-4.9-2.6-4.9 2.6.9-5.5-4-3.9 5.5-.8z"/>',
];
?>
<article class="sup-post tilt-<?= $p->getId() % 3 ?><?= $isPro ? ' is-from-pro' : '' ?><?= $isReply ? ' is-reply' : '' ?><?= $p->getEpingle() ? ' is-pinned' : '' ?><?= $masked ? ' is-masked' : '' ?>" id="post-<?= $p->getId() ?>">
  <header class="sup-post-head">
    <span class="sup-initial<?= $anon ? ' is-anon' : '' ?>" aria-hidden="true"><?= e($initial) ?></span>
    <div>
      <strong><?= e($who) ?><?= $mine ? ' (you)' : '' ?><?= ($anon && $isAdmin && $name !== null) ? ' · ' . e($name) : '' ?></strong>
      <time datetime="<?= e($p->getCreatedAt()) ?>"><?= e(date('j M Y, H:i', strtotime($p->getCreatedAt()))) ?></time>
    </div>
    <span class="sup-badges">
      <?php if ($isPro): ?><span class="sup-badge is-pro">Professional</span><?php endif; ?>
      <?php if ($isAnim): ?><span class="sup-badge">Facilitator</span><?php endif; ?>
      <?php if ($p->getEpingle()): ?><span class="sup-badge is-pin">Pinned</span><?php endif; ?>
      <?php if ($isAdmin && $p->getStatut() !== 'visible'): ?><span class="sup-badge is-warn"><?= $masked ? 'Hidden' : 'Reported' ?> (<?= $p->getNbSignalements() ?>)</span><?php endif; ?>
    </span>
  </header>

  <?php if ($hidden): ?>
    <p class="sup-muted">This message was hidden by the moderators.</p>
  <?php else: ?>
    <div class="sup-post-body"><?= nl2br(e((string) $p->getContenu())) ?></div>
    <?php if (!$isReply && $canWrite && !$mine && !$p->getEpingle() && empty($replies[$p->getId()])): ?><p class="sup-waiting">Nobody has answered yet. A few words are enough.</p><?php endif; ?>
    <?php if ($isPro): ?><p class="sup-muted sup-pro-hint"><a href="index.php?action=medical_network">Book an appointment with a professional</a>. A message here doesn't replace medical advice.</p><?php endif; ?>

    <div class="sup-post-foot">
      <div class="sup-reacts" role="group" aria-label="Reactions">
        <?php foreach ($rxLabels as $kind => $label):
            $n = (int) ($rx['counts'][$kind] ?? 0); $on = !empty($rx['mine'][$kind]); ?>
          <?php if ($canWrite && !$masked): ?>
            <form method="post" action="index.php?action=post_react" class="inline-form">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= $p->getId() ?>"><input type="hidden" name="kind" value="<?= $kind ?>"><input type="hidden" name="page" value="<?= (int) ($page ?? 1) ?>">
              <button type="submit" class="sup-react is-<?= $kind ?>" aria-pressed="<?= $on ? 'true' : 'false' ?>">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $rxIcons[$kind] ?></svg>
                <span><?= $label ?></span><?php if ($n): ?><b><?= $n ?></b><?php endif; ?>
              </button>
            </form>
          <?php elseif ($n): ?>
            <span class="sup-react is-<?= $kind ?>"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $rxIcons[$kind] ?></svg><span><?= $label ?></span><b><?= $n ?></b></span>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
      <div class="sup-post-tools">
        <?php if (!$mine): ?>
          <form method="post" action="index.php?action=post_report" class="inline-form" data-confirm="Report this message to the moderators?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $p->getId() ?>">
            <button class="sup-mini" type="submit">Report</button>
          </form>
        <?php endif; ?>
        <?php if ($mine && $canWrite): ?>
          <?php if (!$masked): ?><a class="sup-mini" href="index.php?action=post_edit&amp;id=<?= $p->getId() ?>">Edit</a><?php endif; ?>
          <form method="post" action="index.php?action=post_delete" class="inline-form" data-confirm="Delete this message?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $p->getId() ?>">
            <input type="hidden" name="back" value="group"><input type="hidden" name="group_id" value="<?= $group->getId() ?>">
            <button class="sup-mini is-danger" type="submit">Delete</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($isAdmin): ?>
    <div class="sup-admin">
      <?php if (!$isReply): ?><?= $adminForm($p, 'epingler', $p->getEpingle() ? 'Unpin' : 'Pin') ?><?php endif; ?>
      <?php if (!$masked): ?><?= $adminForm($p, 'masquer', 'Hide') ?><?php endif; ?>
      <?php if ($p->getStatut() !== 'visible'): ?><?= $adminForm($p, 'retablir', 'Restore') ?><?php endif; ?>
      <?= $adminForm($p, 'supprimer', 'Delete', 'is-danger', 'Permanently delete this message?') ?>
      <?php if (!$mine): ?><?= $adminForm($p, 'bloquer', 'Block the author', 'is-danger', 'Block the author of this message?') ?><?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if (!$isReply && $canWrite && !$masked): ?>
    <details class="sup-reply-box">
      <summary>Reply</summary>
      <form method="post" action="index.php?action=post_create" data-sp-validate data-anon-form>
        <?= csrf_field() ?>
        <input type="hidden" name="group_id" value="<?= $group->getId() ?>"><input type="hidden" name="parent_id" value="<?= $p->getId() ?>">
        <label for="reply-<?= $p->getId() ?>" class="sr-only">Your reply</label>
        <textarea id="reply-<?= $p->getId() ?>" name="contenu" rows="3" maxlength="1000" data-count ></textarea>
        <div class="sup-starts" data-starts="reply-<?= $p->getId() ?>" hidden><button type="button">Thank you for writing this.</button><button type="button">I have been there too.</button><button type="button">What helped me was</button></div>
        <div class="sup-write-foot">
          <label class="sup-switch"><input type="checkbox" name="anonyme" value="1" data-anon-toggle><span class="sup-switch-ui" aria-hidden="true"></span><span>Stay anonymous</span></label>
          <p class="sup-as" data-anon-preview data-name="<?= e((string) ($_SESSION['username'] ?? '')) ?>">Signed <strong><?= e((string) ($_SESSION['username'] ?? '')) ?></strong></p>
          <button class="btn btn-primary" type="submit">Send</button>
        </div>
      </form>
    </details>
  <?php endif; ?>
</article>
