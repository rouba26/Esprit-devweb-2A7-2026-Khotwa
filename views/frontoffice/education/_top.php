<?php
/* Shared top of the Prevention & Education pages (home look + the module's small menu).
   Expects $pageTitle and $eduTab (academy, progress, mine). */
$homeLook = true;
$place = 'library';
$currentPage = 'academy';
$eduTab = $eduTab ?? '';
$eduLinks = ['academy' => ['academy', 'The shelves'], 'progress' => ['academy_progress', 'My library card']];
if (in_array($_SESSION['role'] ?? '', ['professional', 'admin'], true)) { $eduLinks['mine'] = ['lesson_mine', 'Lessons I write']; }
?>
<!DOCTYPE html>
<html lang="en">
<head><?php require_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="acct pl pl-library">
<?php require_once FRONT_INC . 'public_nav.php'; ?>
<main class="edu" id="main">
  <nav class="pp-tabs edu-tabs" aria-label="Prevention and education">
    <?php foreach ($eduLinks as $key => [$tabAct, $tabLabel]): ?>
      <a href="index.php?action=<?= $tabAct ?>"<?= $eduTab === $key ? ' aria-current="page"' : '' ?>><?= e($tabLabel) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php render_flashes(); ?>
