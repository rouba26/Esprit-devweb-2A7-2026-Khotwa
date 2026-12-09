<?php
// Top of the Smart Orientation pages: <head>, menu, tabs and messages
// (the page sets $pageTitle, and $soTab when the tabs must be shown)
$currentPage = 'orientation';
$isOrientationPage = true;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php include_once FRONT_INC . 'head.php'; ?>
</head>
<body id="top" class="so-body">
<?php include_once FRONT_INC . 'spinner.php'; ?>
<?php include_once FRONT_INC . 'navbar.php'; ?>
<main class="so-page" id="main">
<?php if (isset($soTab)): ?>
  <?php include __DIR__ . '/_module_nav.php'; ?>
<?php endif; ?>
  <div class="so-flash"><?php render_flashes(); ?></div>
