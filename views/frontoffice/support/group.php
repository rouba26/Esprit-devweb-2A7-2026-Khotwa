<?php
$pageTitle = $group->getNom();
$supTab = 'groups';
require __DIR__ . '/_top.php';
/* Admin action button (one small POST form + CSRF per decision). */
$adminForm = function (PostModel $p, string $decision, string $label, string $cls = '', string $confirm = '') use ($group): string {
    return '<form method="post" action="index.php?action=admin_post_decision" class="inline-form"'
        . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '>'
        . csrf_field()
        . '<input type="hidden" name="id" value="' . $p->getId() . '"><input type="hidden" name="back" value="group">'
        . '<input type="hidden" name="group_id" value="' . $group->getId() . '">'
        . '<button class="sup-mini ' . e($cls) . '" name="decision" value="' . e($decision) . '" type="submit">' . e($label) . '</button></form>';
};
$myName = (string) ($_SESSION['username'] ?? '');
$reactions = $reactions ?? [];
?>
<div class="sup-seat">
<div class="sup-side">
  <a class="or-link" href="index.php?action=support_groups">All circles</a>
  <h1><?= e($group->getNom()) ?></h1>
  <p class="mn-lead"><?= nl2br(e((string) $group->getDescription())) ?></p>
  <?php if ($group->getAnimateurNom()): ?><p>Led by <strong><?= e($group->getAnimateurNom()) ?></strong>, verified professional.</p><?php endif; ?>
  <?php if ($group->getRegles()): ?><details class="sup-rules"><summary>What we agree on here</summary><p><?= nl2br(e($group->getRegles())) ?></p></details><?php endif; ?>
  <?php if (!$group->isActive()): ?><p class="or-slip">This circle is archived. You can read the messages but not write new ones.</p><?php endif; ?>
  <?php if ($isAdmin): ?><p><a class="or-link" href="index.php?action=admin_support_moderation">Moderation queue</a></p><?php endif; ?>
<?php if ($group->isActive()): ?>
  <form class="sup-pad" method="post" action="index.php?action=post_create" data-sp-validate data-anon-form>
    <?= csrf_field() ?><input type="hidden" name="group_id" value="<?= $group->getId() ?>">
    <label for="contenu">Say something, or only one word</label>
    <textarea id="contenu" name="contenu" rows="5" maxlength="1000" data-count><?= e($old['contenu'] ?? '') ?></textarea>
    <div class="sup-starts" data-starts="contenu" hidden><span>Not sure how to begin?</span><button type="button">Today was hard because</button><button type="button">I am proud that</button><button type="button">Has anyone here</button><button type="button">I only want to say</button></div>
    <label class="sup-switch"><input type="checkbox" name="anonyme" value="1" <?= !empty($old['anonyme']) ? 'checked' : '' ?> data-anon-toggle><span class="sup-switch-ui" aria-hidden="true"></span><span>Stay anonymous</span></label>
    <p class="sup-as" data-anon-preview data-name="<?= e($myName) ?>">Signed <strong><?= !empty($old['anonyme']) ? 'Anonymous member' : e($myName) ?></strong></p>
    <label class="ec-consent"><input type="checkbox" name="echo_consent" value="1"><span>Allow this message to appear anonymously in <strong>Les Échos</strong> if a moderator approves it.</span></label>
    <div class="ec-panel" data-echoes data-match-url="index.php?action=echo_match" data-helpful-url="index.php?action=echo_helpful" data-theme="<?= e($group->getTheme()) ?>" data-csrf="<?= e(UserController::getCsrfToken()) ?>" data-input="contenu" hidden>
      <div class="ec-head"><strong>Les Échos</strong><span>Anonymous words from members who felt something similar</span></div>
      <div class="ec-alert" data-echoes-distress hidden role="alert"></div>
      <div class="ec-list" data-echoes-list></div>
    </div>
    <button class="btn btn-primary" type="submit">Share it with the circle</button>
  </form>
  <link rel="stylesheet" href="css/echoes.css?v=1">
  <script defer src="<?= so_asset('js/echoes.js') ?>"></script>
<?php endif; ?>
</div>

<section class="sup-feed" aria-label="Messages">
  <?php if (!$posts): ?><p class="or-note sup-empty">The circle is quiet. The first message can be a simple hello.</p><?php endif; ?>
  <?php foreach ($posts as $top):
      $p = $top; $isReply = false; require __DIR__ . '/_post.php'; ?>
    <?php if (!empty($replies[$top->getId()])): ?>
      <div class="sup-replies">
        <?php foreach ($replies[$top->getId()] as $p): $isReply = true; require __DIR__ . '/_post.php'; endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endforeach; ?>
<?php if ($pages > 1): ?>
  <nav class="sup-pager" aria-label="Pages">
    <?php if ($page > 1): ?><a class="or-link" href="<?= qs(['page' => $page - 1]) ?>">Newer</a><?php endif; ?>
    <span>Page <?= (int) $page ?> of <?= (int) $pages ?></span>
    <?php if ($page < $pages): ?><a class="or-link" href="<?= qs(['page' => $page + 1]) ?>">Older</a><?php endif; ?>
  </nav>
<?php endif; ?>
</section>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
