<?php $pageTitle = 'Inscrits'; $currentPage = 'events'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="">
<?php require_once FRONT_INC . 'spinner.php'; require_once FRONT_INC . 'navbar.php'; ?>
<main class="page narrow-lg">
  <?php render_flashes(); ?>
  <p class="hint"><a href="index.php?action=organized">← Mes événements organisés</a></p>
  <div class="panel">
    <?php require __DIR__ . '/_registrants.php'; ?>
    <a class="btn btn-sm" href="index.php?action=event_export&amp;id=<?= $e->getId() ?>">⬇ Export CSV</a>
  </div>
</main>
<?php require_once FRONT_INC . 'footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
</body>
</html>
