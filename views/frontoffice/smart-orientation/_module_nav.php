<?php
// Tabs of the Smart Orientation space (null = page not available yet)
// Only the two tabs in use are shown. Each tab: action, label, short hint.
$tabs = [
    'espace' => ['so_space', 'Vue d’ensemble', 'Ton tableau de bord'],
    'resultat' => ['so_result_last', 'Mon résultat', 'Ta dernière évaluation'],
];
?>
<div class="so-tabs-wrap">
<nav class="so-tabs" aria-label="Navigation du module Smart Orientation">
  <?php foreach ($tabs as $key => $tab):
    $action = $tab[0];
    $label = $tab[1];
    $hint = $tab[2]; ?>
    <?php if ($action === null): ?>
      <span class="so-tab-off" aria-disabled="true" title="Fonctionnalité hors périmètre actuel"><?= e($label) ?><span class="sr-only"> (temporairement indisponible)</span></span>
    <?php elseif ($soTab === $key): ?>
      <a href="index.php?action=<?= e($action) ?>" class="so-tab so-tab-<?= e($key) ?> on" aria-current="page"><?= e($label) ?><small class="so-tab-hint"><?= e($hint) ?></small></a>
    <?php else: ?>
      <a href="index.php?action=<?= e($action) ?>" class="so-tab so-tab-<?= e($key) ?>"><?= e($label) ?><small class="so-tab-hint"><?= e($hint) ?></small></a>
    <?php endif; ?>
  <?php endforeach; ?>
</nav>
</div>
