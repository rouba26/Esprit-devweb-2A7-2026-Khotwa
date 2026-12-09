<?php
// Page "Questions" of Smart Orientation (back office): list with filters
$pageTitle = 'Smart Orientation · Questions';
$soAdminTab = 'questions';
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
    <input type="hidden" name="action" value="admin_so_questions">
    <select name="categorie"><option value="">Toutes les catégories</option><?php foreach (SO_CATEGORIES as $key => $label): ?><option value="<?= $key ?>" <?php if ($fCat === $key) { echo 'selected'; } ?>><?= e($label) ?></option><?php endforeach; ?></select>
    <select name="etat"><option value="">Tous les états</option><option value="actif" <?php if ($fEtat === 'actif') { echo 'selected'; } ?>>Actives</option><option value="inactif" <?php if ($fEtat === 'inactif') { echo 'selected'; } ?>>Désactivées</option></select>
    <button class="btn btn-primary" type="submit">Filtrer</button><span class="spacer"></span>
    <a class="btn btn-primary" href="index.php?action=admin_so_question_form">+ Nouvelle question</a>
  </form>
  <p class="hint"><?= count($rows) ?> question(s). Une question utilisée dans une évaluation ne peut plus être supprimée : elle peut seulement être désactivée.</p>
  <div class="table-wrap"><table class="soa-table">
    <thead><tr><th>Ordre</th><th>Question</th><th>Catégorie</th><th>Dimension</th><th>Rôle</th><th>Coef.</th><th>Condition</th><th>Utilisée</th><th>État</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="10" class="empty">Aucune question.</td></tr><?php endif; ?>
    <?php foreach ($rows as $row):
      $q = $row['q'];
      // text of the question used as a condition (or null)
      $ct = $row['condition_texte'];
      $typeName = get_value(QuestionController::TYPES, $q->getType(), '');

      if ($q->getNiveau() === 'depistage') {
          $roleName = 'Dépistage';
      } else {
          $roleName = 'Approfondissement';
      }

      if ($q->getActif()) {
          $stateClass = 'badge-on';
          $stateName = 'Active';
          $toggleName = 'Désactiver';
      } else {
          $stateClass = 'badge-off';
          $stateName = 'Désactivée';
          $toggleName = 'Activer';
      } ?>
      <tr>
        <td class="nw"><?= $q->getOrdre() ?></td>
        <td><?= e($q->getTexte()) ?><br><small><?= e($typeName) ?> · <?= count($q->getOptions()) ?> réponses<?php if ($q->getCode()) { echo ' · ' . e($q->getCode()); } ?><?php if ($q->getGroupe()) { echo ' · groupe ' . e($q->getGroupe()); } ?></small></td>
        <td class="nw"><?= so_cat($q->getCategorie()) ?></td><td class="nw"><?= so_dim($q->getDimension()) ?></td>
        <td class="nw"><?= $roleName ?></td>
        <td class="nw"><?= e((string) $q->getCoefficient()) ?></td>
        <td><?php if ($ct) { echo '<small>si « ' . e(mb_strimwidth($ct, 0, 40, '…')) . ' » ' . e((string) $q->getConditionOperateur()) . ' ' . (int) $q->getConditionValeur() . '</small>'; } else { echo '—'; } ?></td>
        <td class="nw"><?= $q->getUsage() ?></td>
        <td><span class="badge <?= $stateClass ?>"><?= $stateName ?></span></td>
        <td class="actions">
          <a class="btn btn-sm" href="index.php?action=admin_so_question_form&amp;id=<?= $q->getId() ?>">Modifier</a>
          <form method="post" action="index.php?action=admin_so_question_toggle" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $q->getId() ?>"><button class="btn btn-sm btn-ghost"><?= $toggleName ?></button></form>
          <?php if ($q->getUsage() === 0): ?><form method="post" action="index.php?action=admin_so_question_delete" class="inline" data-confirm="Supprimer définitivement cette question ?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $q->getId() ?>"><button class="btn btn-sm btn-danger">Supprimer</button></form><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>
<?php include_once BACK_INC . 'footer.php'; ?>
<?php include_once BACK_INC . 'scripts.php'; ?>
</body>
</html>
