<?php
// Page "Évaluations" of Smart Orientation (back office): list with filters
$pageTitle = 'Smart Orientation · Évaluations';
$soAdminTab = 'assessments';
$currentPage = 'orientation';
$isOrientationPage = true;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php include_once BACK_INC . 'head.php'; ?>
</head>
<body>
<?php include_once BACK_INC . 'sidebar.php'; ?>
<?php include __DIR__ . '/_nav.php'; ?>
<div class="card panel">
  <form class="filters" method="get" action="index.php">
    <input type="hidden" name="action" value="admin_so_assessments">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Utilisateur ou e-mail" aria-label="Rechercher un utilisateur">
    <select name="categorie" aria-label="Type"><option value="">Tous les types</option><?php foreach (SO_MODES as $key => $label): ?><option value="<?= e($key) ?>" <?php if ($cat === $key) { echo 'selected'; } ?>><?= e($label) ?></option><?php endforeach; ?></select>
    <select name="niveau" aria-label="Niveau"><option value="">Tous les niveaux</option><?php foreach (SO_NIVEAUX as $key => $label): ?><option value="<?= e($key) ?>" <?php if ($niv === $key) { echo 'selected'; } ?>><?= e($label) ?></option><?php endforeach; ?></select>
    <button class="btn btn-primary" type="submit">Filtrer</button>
    <?php if ($q !== '' || $cat !== '' || $niv !== ''): ?><a class="btn btn-ghost" href="index.php?action=admin_so_assessments">Réinitialiser</a><?php endif; ?>
  </form>
  <div class="table-wrap"><table class="soa-table">
    <thead><tr><th>#</th><th>Date</th><th>Utilisateur</th><th>Type</th><th>Score</th><th>Niveau</th><th>Réponses</th><th>Actions</th></tr></thead><tbody>
    <?php if (!$rows): ?><tr><td colspan="8" class="hint">Aucune évaluation ne correspond à ces critères.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?><tr>
      <td class="nw"><?= (int) $r['id'] ?></td>
      <td class="nw"><?= so_date($r['created_at'], true) ?></td>
      <td><strong><?= e($r['username']) ?></strong><br><small><?= e($r['email']) ?></small></td>
      <td><?= so_cat($r['categorie']) ?></td>
      <td class="nw"><?= so_pct($r['pourcentage']) ?><?php if ($r['alerte']) { echo ' ⚠'; } ?></td>
      <td><span class="soa-badge <?= e($r['niveau']) ?>"><?= e(get_value(SO_NIVEAUX, $r['niveau'], $r['niveau'])) ?></span></td>
      <td class="nw"><?= (int) $r['nb_reponses'] ?></td>
      <td class="actions"><a class="btn btn-sm" href="index.php?action=admin_so_assessment&amp;id=<?= (int) $r['id'] ?>">Voir</a>
        <form method="post" action="index.php?action=admin_so_assessment_delete" class="inline" data-confirm="Supprimer définitivement l'évaluation #<?= (int) $r['id'] ?> et toutes ses réponses ?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-danger">Supprimer</button></form></td>
    </tr><?php endforeach; ?></tbody></table></div>
</div>
<?php include_once BACK_INC . 'footer.php'; ?>
<?php include_once BACK_INC . 'scripts.php'; ?>
</body>
</html>
