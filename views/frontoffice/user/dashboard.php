<?php $pageTitle = 'Mon espace'; $currentPage = 'dashboard'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once FRONT_INC . 'head.php'; ?><?php if ($user->isPro()): ?><link rel="stylesheet" href="css/pro-workspace.css"><?php else: ?><link rel="stylesheet" href="css/patient-workspace.css"><?php endif; ?></head>
<body id="top" class="">
<?php require_once FRONT_INC . 'spinner.php'; require_once FRONT_INC . 'navbar.php'; ?>
<main class="page">
  <?php render_flashes(); ?>
  <?php if ($user->isPro()): require __DIR__ . "/pro_workspace.php"; else: ?>
  <?php require __DIR__ . "/patient_workspace.php"; ?>
  <?php endif; ?>
</main>
<?php require_once FRONT_INC . 'footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
</body>
</html>
