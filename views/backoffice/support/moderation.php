<?php $pageTitle = 'Modération'; $currentPage = 'support_moderation'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once BACK_INC . 'head.php'; ?><link rel="stylesheet" href="css/support.css"></head>
<body>
<?php require_once BACK_INC . 'sidebar.php'; ?>
<div class="card panel">
  <form class="filters" method="get" action="index.php">
    <input type="hidden" name="action" value="admin_support_moderation">
    <select name="statut"><option value="">Signalés et masqués</option>
      <option value="signale" <?= $statut === 'signale' ? 'selected' : '' ?>>Signalés</option>
      <option value="masque" <?= $statut === 'masque' ? 'selected' : '' ?>>Masqués</option></select>
    <button class="btn btn-primary" type="submit">Filtrer</button>
    <span class="hint"><?= (int) $total ?> message(s)</span>
  </form>
  <p class="hint">Tu vois l'auteur réel pour modérer. Les capsules et « Mon futur moi » ne sont jamais accessibles ici.</p>
  <div class="table-wrap tbl-wrap"><table class="tbl">
    <thead><tr><th>Date</th><th>Groupe</th><th>Auteur</th><th>Message</th><th>Signal.</th><th>Statut</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (!$posts): ?><tr><td colspan="7" class="empty">Rien à modérer 🎉</td></tr><?php endif; ?>
    <?php foreach ($posts as $p): $masked = $p->getStatut() === 'masque'; ?>
      <tr>
        <td><?= e(substr($p->getCreatedAt(), 0, 16)) ?></td>
        <td><?= e($p->getGroupName() ?? '—') ?></td>
        <td><?= e($p->getAuthorName() ?? '') ?><?= $p->getAnonyme() ? ' <small>(anonyme)</small>' : '' ?><?= $p->getAuthorRole() === 'professional' ? ' <small>(pro)</small>' : '' ?></td>
        <td class="sp-excerpt"><?= $p->isReply() ? '<small>[réponse]</small> ' : '' ?><?= e(mb_strimwidth((string) $p->getContenu(), 0, 200, '…')) ?></td>
        <td><?= $p->getNbSignalements() ?></td>
        <td><span class="badge <?= $masked ? 'badge-off' : 'badge-wait' ?>"><?= $masked ? 'Masqué' : 'Signalé' ?></span></td>
        <td class="actions">
          <?php foreach ([['masquer', 'Masquer', '', ''], ['retablir', 'Rétablir', '', ''], ['supprimer', 'Supprimer', 'btn-danger', 'Supprimer définitivement ce message ?'],
                          ['bloquer', "Bloquer l'auteur", 'btn-danger', "Bloquer l'auteur de ce message ?"]] as [$d, $l, $cls, $conf]):
              if ($d === 'masquer' && $masked) { continue; } ?>
            <form method="post" action="index.php?action=admin_post_decision" class="inline"<?= $conf !== '' ? ' data-confirm="' . e($conf) . '"' : '' ?>>
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= $p->getId() ?>">
              <button class="btn btn-sm <?= e($cls) ?>" name="decision" value="<?= e($d) ?>" type="submit"><?= e($l) ?></button>
            </form>
          <?php endforeach; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php if ($pages > 1): ?>
  <div class="pager">
    <?php if ($page > 1): ?><a href="<?= qs(['page' => $page - 1]) ?>">← Précédent</a><?php endif; ?>
    <span>Page <?= (int) $page ?> / <?= (int) $pages ?></span>
    <?php if ($page < $pages): ?><a href="<?= qs(['page' => $page + 1]) ?>">Suivant →</a><?php endif; ?>
  </div>
  <?php endif; ?>
</div>
<?php require_once BACK_INC . 'footer.php'; require_once BACK_INC . 'scripts.php'; ?>
</body>
</html>
