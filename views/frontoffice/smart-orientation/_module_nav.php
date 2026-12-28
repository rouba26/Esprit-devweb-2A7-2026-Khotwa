<?php
// Tabs of the Smart Orientation space: they stick out of the page like the tabs of a notebook
$tabs = [
    'espace' => ['so_space', 'Overview'],
    'resultat' => ['so_result_last', 'My result'],
    'intelligence' => ['ri_space', 'My journey analysis'],
    'companion' => ['so_companion', 'Talk with the listener'],
];
?>
<nav class="or-tabs" aria-label="Smart Orientation navigation">
  <?php foreach ($tabs as $key => $tab): ?>
    <a href="index.php?action=<?= e($tab[0]) ?>" <?php if ($soTab === $key) { echo 'class="on" aria-current="page"'; } ?>><?= e($tab[1]) ?></a>
  <?php endforeach; ?>
</nav>
