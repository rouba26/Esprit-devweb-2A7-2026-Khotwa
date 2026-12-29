<?php
// Menu on the left and top bar of the back office
if (!isset($currentPage)) {
    $currentPage = 'dashboard';
}
$sidebarTitle = 'Dashboard';
if (isset($pageTitle)) {
    $sidebarTitle = $pageTitle;
}
$adminName = get_value($_SESSION, 'username');
?>
<div class="admin-wrapper">
  <aside class="sidebar sb" id="sidebar">
    <a class="brand" href="index.php?action=admin"><img src="img/logo.svg" alt="" width="28" height="28"> Khotwa <small>Admin</small></a>
    <nav>
      <a class="<?= active_class('dashboard', $currentPage) ?>" href="index.php?action=admin">▦ Dashboard</a>
      <a class="<?= active_class('users', $currentPage) ?>" href="index.php?action=admin_users">☺ Utilisateurs</a>
      <a class="<?= active_class('pros', $currentPage) ?>" href="index.php?action=admin_pros">✚ Professionnels
        <?php if (!empty($pendingPros)): ?><span class="pill"><?= (int) $pendingPros ?></span><?php endif; ?></a>
      <a class="<?= active_class('logs', $currentPage) ?>" href="index.php?action=admin_logs">☰ Journal d'activité</a>
      <div class="nav-title">Modules</div>
      <a class="<?= active_class('orientation', $currentPage) ?>" href="index.php?action=admin_so">◉ M1 · Smart Orientation</a>
      <div class="nav-title">Modules à venir</div>
      <a class="soon" href="#">M2 · Medical Network</a>
      <a class="soon" href="#">M3 · Recovery Journey</a>
      <a class="soon" href="#">M4 · Emotional Support</a>
      <a class="<?= active_class('education', $currentPage) ?>" href="index.php?action=admin_learning_stats">◈ M5 · Prevention &amp; Edu</a>
      <a class="<?= active_class('lessons', $currentPage) ?>" href="index.php?action=admin_lessons">  · Lessons</a>
      <a class="<?= active_class('quizzes', $currentPage) ?>" href="index.php?action=admin_quizzes">  · Quizzes &amp; games</a>
      <a class="<?= active_class('myths', $currentPage) ?>" href="index.php?action=admin_myths">  · Myth or fact</a>
      <a class="soon" href="#">M6 · Awareness</a>
      <div class="nav-title">Navigation</div>
      <a href="index.php?action=home">↗ Voir le site</a>
    </nav>
    <div class="sidebar-footer">
      <div class="who"><?= e($adminName) ?></div>
      <div class="role-tag">Administrateur</div>
      <a class="logout" href="index.php?action=logout">Déconnexion</a>
    </div>
  </aside>
  <div class="main adm-main">
    <div class="topbar top">
      <button class="menu-btn tog" type="button" data-sidebar-toggle aria-label="Menu">☰</button>
      <h1><?= e($sidebarTitle) ?></h1>
      <span class="env-tag">BACKOFFICE</span>
    </div>
    <div class="content adm-content">
      <?php render_flashes(); ?>
