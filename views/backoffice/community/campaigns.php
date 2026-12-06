<?php $pageTitle = 'Campagnes'; $currentPage = 'campaigns'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once BACK_INC . 'head.php'; ?></head>
<body>
<?php require_once BACK_INC . 'sidebar.php'; ?>
<div class="card panel">
  <div class="filters"><span class="hint"><?= count($campaigns) ?> campagne(s)</span><span class="spacer"></span>
    <a class="btn btn-primary" href="index.php?action=admin_campaign_create">+ Ajouter</a></div>
  <div class="table-wrap tbl-wrap"><table class="tbl">
    <thead><tr><th>ID</th><th>Titre</th><th>Période</th><th>Statut</th><th>Événements</th><th>Actions</th></tr></thead><tbody>
    <?php if (!$campaigns): ?><tr><td colspan="6" class="empty">Aucune campagne.</td></tr><?php endif; ?>
    <?php foreach ($campaigns as $c): $cls = ['en_cours' => 'badge-on', 'planifiee' => 'badge-wait', 'terminee' => 'badge-off'][$c->getStatut()]; ?>
      <tr><td><?= $c->getId() ?></td><td><?= e($c->getTitre()) ?></td>
        <td><?= e(fmt_date($c->getDateDebut())) ?> → <?= e(fmt_date($c->getDateFin())) ?></td>
        <td><span class="badge <?= $cls ?>"><?= e(campaign_status_label($c->getStatut())) ?></span></td>
        <td><?= $c->getNbEvents() ?></td>
        <td class="actions">
          <a class="btn btn-sm" href="index.php?action=admin_events&amp;campaign=<?= $c->getId() ?>">Événements</a>
          <a class="btn btn-sm" href="index.php?action=admin_campaign_edit&amp;id=<?= $c->getId() ?>">Modifier</a>
          <form method="post" action="index.php?action=admin_campaign_delete" class="inline" data-confirm="Supprimer la campagne « <?= e($c->getTitre()) ?> » ?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $c->getId() ?>">
            <button class="btn btn-sm btn-danger" type="submit">Supprimer</button></form>
        </td></tr>
    <?php endforeach; ?></tbody></table></div>
</div>
<?php require_once BACK_INC . 'footer.php'; require_once BACK_INC . 'scripts.php'; ?>
</body>
</html>
