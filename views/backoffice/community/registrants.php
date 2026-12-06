<?php $pageTitle = 'Inscrits'; $currentPage = 'events'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once BACK_INC . 'head.php'; ?></head>
<body>
<?php require_once BACK_INC . 'sidebar.php'; ?>
<div class="card panel">
  <?php require __DIR__ . '/../../frontoffice/community/_registrants.php'; ?>
  <p style="margin-top:14px"><a class="btn btn-sm" href="index.php?action=event_export&amp;id=<?= $e->getId() ?>">⬇ Export CSV</a>
  <a class="btn btn-sm btn-ghost" href="index.php?action=admin_events">← Retour</a></p>
</div>
<?php require_once BACK_INC . 'footer.php'; require_once BACK_INC . 'scripts.php'; ?>
</body>
</html>
