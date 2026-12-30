<?php
// Top of the Smart Orientation pages: <head>, menu, tabs and messages
// (the page sets $pageTitle, $soTab when the tabs must be shown, and $soScene: 'room', 'desk' or 'table')
$currentPage = 'orientation';
$isOrientationPage = true;
// every Smart Orientation page uses the home header and footer
$homeLook = true;
if (!isset($soScene)) {
    $soScene = 'table';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php include_once FRONT_INC . 'head.php'; ?>
</head>
<body id="top" class="so-body or-<?= e($soScene) ?>">
<?php include_once FRONT_INC . 'public_nav.php'; ?>
<main class="so-page so-home" id="main">
<?php if (isset($soTab)): ?>
  <?php include __DIR__ . '/_module_nav.php'; ?>
<?php endif; ?>
  <div class="so-flash"><?php render_flashes(); ?></div>
