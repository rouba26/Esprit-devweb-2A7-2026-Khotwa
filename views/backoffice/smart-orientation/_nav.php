<?php
// Tabs of the Smart Orientation back office
$soTabs = [
    'stats' => ['admin_so', 'Statistiques'],
    'questions' => ['admin_so_questions', 'Questions'],
    'assessments' => ['admin_so_assessments', 'Évaluations'],
    'settings' => ['admin_so_settings', 'Paramètres'],
];
?>
<nav class="soa-nav" aria-label="Smart Orientation">
  <?php foreach ($soTabs as $tabKey => $tab): ?>
    <a href="index.php?action=<?= $tab[0] ?>" class="<?php if ($soAdminTab === $tabKey) { echo 'on'; } ?>"><?= e($tab[1]) ?></a>
  <?php endforeach; ?>
</nav>
<p class="hint soa-privacy">Back Office M1 : gestion des questions, des évaluations des utilisateurs, des patterns et des recommandations.</p>
