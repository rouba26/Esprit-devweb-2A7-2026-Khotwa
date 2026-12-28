<?php
$pageTitle = 'My posts';
$supTab = 'mine';
require __DIR__ . '/_top.php';
?>
<header class="sup-head"><h1>What I shared</h1><p class="mn-lead">Only you can see this list. Anonymous messages stay anonymous for the other members.</p></header>

<section class="sup-feed is-wall">
  <?php if (!$posts): ?><div class="or-note sup-empty"><p>You have not written anything yet. Reading is fine too.</p><a class="btn btn-primary" href="index.php?action=support_groups">See the circles</a></div><?php endif; ?>
  <?php foreach ($posts as $p): $active = $p->getGroupStatut() === 'actif'; ?>
    <article class="sup-post tilt-<?= $p->getId() % 3 ?><?= $p->getStatut() === 'masque' ? ' is-masked' : '' ?>">
      <header class="sup-post-head">
        <div>
          <a class="sup-group-link" href="index.php?action=support_group&amp;id=<?= (int) $p->getGroupId() ?>"><?= e($p->getGroupName() ?? '') ?></a>
          <time datetime="<?= e($p->getCreatedAt()) ?>"><?= e(date('j M Y, H:i', strtotime($p->getCreatedAt()))) ?></time>
        </div>
        <span class="sup-badges">
          <?php if ($p->isReply()): ?><span class="sup-badge">Reply</span><?php endif; ?>
          <?php if ($p->getAnonyme()): ?><span class="sup-badge">Anonymous</span><?php endif; ?>
          <?php if ($p->getStatut() === 'masque'): ?><span class="sup-badge is-warn">Hidden by the moderators</span>
          <?php elseif ($p->getStatut() === 'signale'): ?><span class="sup-badge is-warn">Under review</span><?php endif; ?>
        </span>
      </header>
      <div class="sup-post-body"><?= nl2br(e((string) $p->getContenu())) ?></div>
      <?php $ec = $echoMap[$p->getId()] ?? ['consent' => false, 'status' => 'none', 'helpful' => 0]; ?>
      <?php if (!$p->isReply() && $p->getStatut() === 'visible'): ?>
        <div class="ec-mine">
          <?php if ($ec['status'] === 'approved' && $ec['consent']): ?>
            <span class="sup-badge">Les Échos: approved</span>
          <?php elseif ($ec['status'] === 'pending' && $ec['consent']): ?>
            <span class="sup-badge">Les Échos: pending moderator review</span>
          <?php elseif ($ec['status'] === 'withdrawn'): ?>
            <span class="sup-badge">Les Échos: withdrawn</span>
          <?php endif; ?>
          <?php if ($ec['helpful'] > 0): ?>
            <span class="sup-muted">This helped <?= (int) $ec['helpful'] ?> <?= (int) $ec['helpful'] === 1 ? 'person' : 'people' ?></span>
          <?php endif; ?>
          <form method="post" action="index.php?action=echo_consent" class="inline-form">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $p->getId() ?>">
            <?php if ($ec['consent'] && in_array($ec['status'], ['pending', 'approved'], true)): ?>
              <button class="sup-mini" type="submit" name="echo_action" value="withdraw">Withdraw from Les Échos</button>
            <?php else: ?>
              <button class="sup-mini" type="submit" name="echo_action" value="offer">Offer for Les Échos</button>
            <?php endif; ?>
          </form>
        </div>
      <?php endif; ?>
      <div class="sup-post-tools">
        <?php if ($active): ?>
          <?php if ($p->getStatut() !== 'masque'): ?><a class="sup-mini" href="index.php?action=post_edit&amp;id=<?= $p->getId() ?>">Edit</a><?php endif; ?>
          <form method="post" action="index.php?action=post_delete" class="inline-form" data-confirm="Delete this message?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $p->getId() ?>"><input type="hidden" name="back" value="mine">
            <button class="sup-mini is-danger" type="submit">Delete</button>
          </form>
        <?php else: ?><span class="sup-muted">Group archived, read only</span><?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
</section>
<?php require __DIR__ . '/_bottom.php'; ?>
