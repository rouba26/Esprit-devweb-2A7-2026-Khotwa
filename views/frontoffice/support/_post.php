<?php
/* Partial : un message ou une réponse. Variables attendues : $p, $group, $me, $isAdmin, $isReply, $adminForm */
$mine   = $p->getUserId() === $me;
$anon   = $p->getAnonyme() === 1;
$name   = $p->getAuthorName();
$masked = $p->getStatut() === 'masque';
$hidden = $masked && !$isAdmin;
$isPro  = !$anon && $p->getAuthorRole() === 'professional' && $p->getAuthorValide() === 1;
$isAnim = !$anon && $group->getAnimateurId() !== null && $p->getUserId() === $group->getAnimateurId();
$canWrite = $group->isActive();
?>
<article class="sp-post <?= $p->getEpingle() ? 'sp-pinned' : '' ?> <?= $masked ? 'sp-masked' : '' ?>" id="post-<?= $p->getId() ?>">
  <header class="sp-meta">
    <strong>
      <?php if ($anon): ?>Membre anonyme<?= $mine ? ' (toi)' : '' ?><?= ($isAdmin && $name !== null) ? ' · ' . e($name) : '' ?>
      <?php else: ?><?= e($name ?? '') ?><?= $mine ? ' (toi)' : '' ?><?php endif; ?>
    </strong>
    <?php if ($isPro): ?><span class="sp-badge sp-badge-pro">Professionnel</span><?php endif; ?>
    <?php if ($isAnim): ?><span class="sp-badge sp-badge-anim">Animateur</span><?php endif; ?>
    <?php if ($p->getEpingle()): ?><span class="sp-badge sp-badge-anim">Épinglé</span><?php endif; ?>
    <?php if ($isAdmin && $p->getStatut() !== 'visible'): ?>
      <span class="sp-badge <?= $masked ? 'sp-badge-off' : 'sp-badge-warn' ?>"><?= $masked ? 'Masqué' : 'Signalé' ?> (<?= $p->getNbSignalements() ?>)</span>
    <?php endif; ?>
    <span><?= e(substr($p->getCreatedAt(), 0, 16)) ?></span>
  </header>

  <?php if ($hidden): ?>
    <p class="hint">Ce message a été masqué par la modération.</p>
  <?php else: ?>
    <div class="sp-body"><?= nl2br(e((string) $p->getContenu())) ?></div>
    <?php if ($isPro): ?><p class="hint"><a href="index.php?action=medical_network">Prendre rendez-vous avec un professionnel</a> · ne remplace pas un avis médical.</p><?php endif; ?>

    <div class="sp-actions">
      <?php if (!$mine): ?>
        <form method="post" action="index.php?action=post_report" class="inline-form" data-confirm="Signaler ce message à la modération ?">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= $p->getId() ?>">
          <button class="btn btn-sm" type="submit">Signaler</button>
        </form>
      <?php endif; ?>
      <?php if ($mine && $canWrite): ?>
        <?php if (!$masked): ?><a class="btn btn-sm" href="index.php?action=post_edit&amp;id=<?= $p->getId() ?>">Modifier</a><?php endif; ?>
        <form method="post" action="index.php?action=post_delete" class="inline-form" data-confirm="Supprimer ce message ?">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= $p->getId() ?>">
          <input type="hidden" name="back" value="group"><input type="hidden" name="group_id" value="<?= $group->getId() ?>">
          <button class="btn btn-sm btn-danger" type="submit">Supprimer</button>
        </form>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ($isAdmin): ?>
    <div class="sp-actions">
      <?php if (!$isReply): ?><?= $adminForm($p, 'epingler', $p->getEpingle() ? 'Désépingler' : 'Épingler') ?><?php endif; ?>
      <?php if (!$masked): ?><?= $adminForm($p, 'masquer', 'Masquer') ?><?php endif; ?>
      <?php if ($p->getStatut() !== 'visible'): ?><?= $adminForm($p, 'retablir', 'Rétablir') ?><?php endif; ?>
      <?= $adminForm($p, 'supprimer', 'Supprimer', 'btn-danger', 'Supprimer définitivement ce message ?') ?>
      <?php if (!$mine): ?><?= $adminForm($p, 'bloquer', "Bloquer l'auteur", 'btn-danger', "Bloquer l'auteur de ce message ?") ?><?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if (!$isReply && $canWrite && !$masked): ?>
    <details class="sp-reply-box">
      <summary>Répondre</summary>
      <form method="post" action="index.php?action=post_create" data-sp-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="group_id" value="<?= $group->getId() ?>"><input type="hidden" name="parent_id" value="<?= $p->getId() ?>">
        <label for="reply-<?= $p->getId() ?>">Ta réponse</label>
        <textarea id="reply-<?= $p->getId() ?>" name="contenu" rows="3" maxlength="1000" data-count></textarea>
        <label class="check"><input type="checkbox" name="anonyme" value="1"> Répondre anonymement</label>
        <button class="btn btn-sm btn-primary" type="submit">Envoyer</button>
      </form>
    </details>
  <?php endif; ?>
</article>
