<?php $pageTitle = 'Mes publications'; $currentPage = 'community'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once FRONT_INC . 'head.php'; ?><link rel="stylesheet" href="css/support.css"></head>
<body id="top" class="">
<?php require_once FRONT_INC . 'spinner.php'; require_once FRONT_INC . 'navbar.php'; ?>
<main class="page">
  <?php render_flashes(); ?>
  <p><a href="index.php?action=support_groups">← Communauté</a></p>
  <div class="panel"><h1>Mes publications</h1><p class="hint">Seul toi vois cette liste. Tes messages anonymes restent anonymes pour les autres membres.</p></div>
  <?php if (!$posts): ?><div class="panel center">Tu n'as encore rien publié.</div><?php endif; ?>
  <?php foreach ($posts as $p): $active = $p->getGroupStatut() === 'actif'; ?>
    <article class="sp-post <?= $p->getStatut() === 'masque' ? 'sp-masked' : '' ?>">
      <header class="sp-meta">
        <a href="index.php?action=support_group&amp;id=<?= (int) $p->getGroupId() ?>"><?= e($p->getGroupName() ?? '') ?></a>
        <?php if ($p->isReply()): ?><span class="sp-badge">Réponse</span><?php endif; ?>
        <?php if ($p->getAnonyme()): ?><span class="sp-badge">Anonyme</span><?php endif; ?>
        <?php if ($p->getStatut() === 'masque'): ?><span class="sp-badge sp-badge-off">Masqué par la modération</span>
        <?php elseif ($p->getStatut() === 'signale'): ?><span class="sp-badge sp-badge-warn">En cours de relecture</span><?php endif; ?>
        <span><?= e(substr($p->getCreatedAt(), 0, 16)) ?></span>
      </header>
      <div class="sp-body"><?= nl2br(e((string) $p->getContenu())) ?></div>
      <div class="sp-actions">
        <?php if ($active): ?>
          <?php if ($p->getStatut() !== 'masque'): ?><a class="btn btn-sm" href="index.php?action=post_edit&amp;id=<?= $p->getId() ?>">Modifier</a><?php endif; ?>
          <form method="post" action="index.php?action=post_delete" class="inline-form" data-confirm="Supprimer ce message ?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $p->getId() ?>"><input type="hidden" name="back" value="mine">
            <button class="btn btn-sm btn-danger" type="submit">Supprimer</button>
          </form>
        <?php else: ?><span class="hint">Groupe archivé : lecture seule</span><?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
</main>
<?php require_once FRONT_INC . 'footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
<script src="js/support.js"></script>
</body>
</html>
