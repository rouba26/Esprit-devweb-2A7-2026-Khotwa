<?php $pageTitle = 'Événements'; $currentPage = 'events'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once BACK_INC . 'head.php'; ?></head>
<body>
<?php require_once BACK_INC . 'sidebar.php'; ?>
<div class="card panel">
  <form class="filters" method="get" action="index.php">
    <input type="hidden" name="action" value="admin_events">
    <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Rechercher un titre…">
    <select name="campaign"><option value="">Toutes les campagnes</option>
      <?php foreach ($campaigns as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $f['campaign'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['titre']) ?></option><?php endforeach; ?></select>
    <select name="statut"><option value="">Tous les statuts</option>
      <option value="publie" <?= $f['statut'] === 'publie' ? 'selected' : '' ?>>Publiés</option>
      <option value="annule" <?= $f['statut'] === 'annule' ? 'selected' : '' ?>>Annulés</option></select>
    <button class="btn btn-primary" type="submit">Filtrer</button>
    <a class="btn btn-ghost" href="index.php?action=admin_events">Réinitialiser</a>
    <span class="spacer"></span>
    <a class="btn btn-primary" href="index.php?action=admin_event_create">+ Ajouter</a>
  </form>
  <p class="hint"><?= (int) $total ?> résultat(s)</p>
  <div class="table-wrap tbl-wrap"><table class="tbl">
    <thead><tr><th>ID</th><th>Titre</th><th>Campagne</th><th>Date</th><th>Lieu</th><th>Inscrits</th><th>État</th><th>Actions</th></tr></thead><tbody>
    <?php if (!$events): ?><tr><td colspan="8" class="empty">Aucun événement.</td></tr><?php endif; ?>
    <?php foreach ($events as $e): $st = EventController::state($e);
      $cls = ['ouvert' => 'badge-on', 'complet' => 'badge-wait', 'annule' => 'badge-off', 'passe' => 'badge-wait'][$st]; ?>
      <tr><td><?= $e->getId() ?></td><td><?= e($e->getTitre()) ?></td><td><?= e($e->getCampaignTitre()) ?></td>
        <td><?= e(fmt_date($e->getDateEvent())) ?> <?= e(substr($e->getHeure(), 0, 5)) ?></td>
        <td><?= e($e->getLieu()) ?><?= $e->getVille() ? ', ' . e($e->getVille()) : '' ?></td>
        <td><?= $e->getNbInscrits() ?> / <?= $e->getCapacite() ?></td>
        <td><span class="badge <?= $cls ?>"><?= e(event_state_label($st)) ?></span></td>
        <td class="actions">
          <a class="btn btn-sm" href="index.php?action=admin_event_registrants&amp;id=<?= $e->getId() ?>">Inscrits</a>
          <a class="btn btn-sm" href="index.php?action=event_export&amp;id=<?= $e->getId() ?>">CSV</a>
          <?php if ($e->getStatut() === 'publie'): ?>
          <a class="btn btn-sm" href="index.php?action=admin_event_edit&amp;id=<?= $e->getId() ?>">Modifier</a>
          <form method="post" action="index.php?action=event_cancel" class="inline" data-confirm="Annuler cet événement ? Les inscrits seront prévenus.">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $e->getId() ?>"><input type="hidden" name="from" value="admin">
            <button class="btn btn-sm" type="submit">Annuler</button></form>
          <?php endif; ?>
          <form method="post" action="index.php?action=admin_event_delete" class="inline" data-confirm="Supprimer définitivement cet événement ?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $e->getId() ?>">
            <button class="btn btn-sm btn-danger" type="submit">Supprimer</button></form>
        </td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?php if ($pages > 1): ?><div class="pager">
    <?php if ($f['page'] > 1): ?><a href="<?= qs(['page' => $f['page'] - 1]) ?>">← Précédent</a><?php endif; ?>
    <span>Page <?= (int) $f['page'] ?> / <?= (int) $pages ?></span>
    <?php if ($f['page'] < $pages): ?><a href="<?= qs(['page' => $f['page'] + 1]) ?>">Suivant →</a><?php endif; ?>
  </div><?php endif; ?>
</div>
<?php require_once BACK_INC . 'footer.php'; require_once BACK_INC . 'scripts.php'; ?>
</body>
</html>
