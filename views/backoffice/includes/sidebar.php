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
      <?php $sbAction = get_value($_GET, 'action', ''); ?>
      <a class="<?= in_array($sbAction, ['admin_appointments'], true) ? 'active' : '' ?>" href="index.php?action=admin_appointments">✚ M2 · Rendez-vous</a>
      <a class="<?= strpos($sbAction, 'admin_consultation') === 0 ? 'active' : '' ?>" href="index.php?action=admin_consultations">▤ M2 · Consultations</a>
      <a class="<?= $sbAction === 'admin_medical_stats' ? 'active' : '' ?>" href="index.php?action=admin_medical_stats">◔ M2 · Statistiques</a>
      <a class="<?= active_class('m3', $currentPage) ?>" href="index.php?action=m3_admin">◎ M3 · Recovery Journey</a>
      <a class="<?= active_class('m5-lessons', $currentPage) ?>" href="index.php?action=admin_lessons">✎ M5 · Leçons</a>
      <a class="<?= active_class('m5-quizzes', $currentPage) ?>" href="index.php?action=admin_quizzes">✓ M5 · Quiz &amp; jeux</a>
      <a class="<?= in_array($sbAction, ['admin_campaigns', 'admin_campaign_create', 'admin_campaign_edit'], true) ? 'active' : '' ?>" href="index.php?action=admin_campaigns">✦ M6 · Campagnes</a>
      <a class="<?= in_array($sbAction, ['admin_events', 'admin_event_create', 'admin_event_edit', 'admin_event_registrants'], true) ? 'active' : '' ?>" href="index.php?action=admin_events">▣ M6 · Événements</a>
      <a class="<?= $sbAction === 'admin_community_stats' ? 'active' : '' ?>" href="index.php?action=admin_community_stats">◔ M6 · Statistiques</a>
      <a class="<?= in_array($sbAction, ['admin_support_groups', 'admin_support_group_create', 'admin_support_group_edit'], true) ? 'active' : '' ?>" href="index.php?action=admin_support_groups">♥ M4 · Groupes de soutien</a>
      <a class="<?= $sbAction === 'admin_support_moderation' ? 'active' : '' ?>" href="index.php?action=admin_support_moderation">⚑ M4 · Modération</a>
      <a class="<?= $sbAction === 'admin_support_stats' ? 'active' : '' ?>" href="index.php?action=admin_support_stats">▥ M4 · Statistiques</a>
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
