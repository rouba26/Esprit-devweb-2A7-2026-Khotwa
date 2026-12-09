<?php
// Tabs of the Smart Orientation space (null = page not available yet)
$tabs = [
    'espace' => ['so_space', 'Vue d’ensemble'],
    'resultat' => ['so_result_last', 'Mon résultat'],
    'parcours' => [null, 'Mon parcours'],
    'objectifs' => [null, 'Objectifs'],
    'prevention' => [null, 'Habitudes & déclencheurs'],
    'evolution' => [null, 'Mon évolution'],
    'recos' => [null, 'Recommandations'],
    'notifications' => [null, 'Notifications'],
];
?>
<nav class="so-tabs" aria-label="Navigation du module Smart Orientation">
  <?php foreach ($tabs as $key => $tab):
    $action = $tab[0];
    $label = $tab[1]; ?>
    <?php if ($action === null): ?>
      <span class="so-tab-off" aria-disabled="true" title="Fonctionnalité hors périmètre actuel"><?= e($label) ?><span class="sr-only"> (temporairement indisponible)</span></span>
    <?php elseif ($soTab === $key): ?>
      <a href="index.php?action=<?= e($action) ?>" class="on" aria-current="page"><?= e($label) ?></a>
    <?php else: ?>
      <a href="index.php?action=<?= e($action) ?>" class="" ><?= e($label) ?></a>
    <?php endif; ?>
  <?php endforeach; ?>
</nav>
