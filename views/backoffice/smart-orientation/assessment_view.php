<?php
// Page of one assessment (back office): summary + answers (read only)
$pageTitle = 'Smart Orientation · Évaluation #' . (int) $a['id'];
$soAdminTab = 'assessments';
$currentPage = 'orientation';
$isOrientationPage = true;

// name of the level
$levelName = get_value(SO_NIVEAUX, $a['niveau'], $a['niveau']);

// list of the detected patterns, like "Stress (80 %)"
$patternTexts = [];
foreach ($patterns as $p) {
    $patternTexts[] = $p['pattern_nom'] . ' (' . (float) $p['score_correspondance'] . ' %)';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php include_once BACK_INC . 'head.php'; ?>
</head>
<body>
<?php include_once BACK_INC . 'sidebar.php'; ?>
<?php include __DIR__ . '/_nav.php'; ?>
<p><a class="btn btn-ghost btn-sm" href="index.php?action=admin_so_assessments">← Toutes les évaluations</a></p>
<div class="card panel">
  <h2>Évaluation #<?= (int) $a['id'] ?></h2>
  <div class="table-wrap"><table class="soa-table"><tbody>
    <tr><th>Utilisateur</th><td><?= e($a['username']) ?> · <small><?= e($a['email']) ?></small></td></tr>
    <tr><th>Date</th><td><?= so_date($a['created_at'], true) ?></td></tr>
    <tr><th>Type</th><td><?= so_cat($a['categorie']) ?></td></tr>
    <tr><th>Score</th><td><?= e((string) (float) $a['score']) ?> / <?= e((string) (float) $a['score_max']) ?> · <?= so_pct($a['pourcentage']) ?></td></tr>
    <tr><th>Niveau</th><td><span class="soa-badge <?= e($a['niveau']) ?>"><?= e($levelName) ?></span><?php if ($a['alerte']) { echo ' · alerte'; } ?></td></tr>
    <tr><th>Tendances détectées</th><td><?php if (count($patternTexts) > 0) { echo e(implode(', ', $patternTexts)); } else { echo '—'; } ?></td></tr>
  </tbody></table></div>
</div>

<div class="card panel">
  <h2>Réponses (<?= count($answers) ?>)</h2>
  <p class="hint">Les réponses sont affichées en lecture seule : seul l'utilisateur peut modifier ses réponses.</p>
  <div class="table-wrap"><table class="soa-table">
    <thead><tr><th>#</th><th>Question</th><th>Type</th><th>Réponse choisie</th><th>Points</th></tr></thead>
    <tbody>
    <?php foreach ($answers as $i => $ans):
      // code of the question, or its number
      $questionCode = $ans['question_code'];
      if (!$questionCode) {
          $questionCode = '#' . (int) $ans['question_id'];
      } ?>
      <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($ans['question_texte']) ?><br><small class="hint"><?= e((string) $questionCode) ?> · coef. <?= e((string) (float) $ans['coefficient']) ?><?php if (!$ans['question_active']) { echo ' · question désactivée'; } ?></small></td>
        <td><?= so_cat($ans['categorie']) ?><br><small class="hint"><?= so_dim($ans['dimension']) ?></small></td>
        <td><strong><?= e($ans['reponse_label']) ?></strong></td>
        <td><?= e((string) (float) $ans['points']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <form method="post" action="index.php?action=admin_so_assessment_delete" class="inline" data-confirm="Supprimer définitivement l'évaluation #<?= (int) $a['id'] ?> et toutes ses réponses ?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="btn btn-danger">Supprimer cette évaluation</button></form>
</div>
<?php include_once BACK_INC . 'footer.php'; ?>
<?php include_once BACK_INC . 'scripts.php'; ?>
</body>
</html>
