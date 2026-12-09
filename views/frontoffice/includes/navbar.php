<?php
// Menu at the top of the pages of the user space
if (!isset($currentPage)) {
    $currentPage = '';
}
$role = get_value($_SESSION, 'role', null);
$logged = !empty($_SESSION['user_id']);

// M2 pages all use $currentPage = 'medical_network': find the exact menu entry from the action
$navAction = get_value($_GET, 'action', '');
if (in_array($navAction, ['medical_network', 'professional_details', 'appointment_booking'], true)) {
    $currentPage = 'medical_network';
} elseif ($navAction === 'my_appointments') {
    $currentPage = 'my_appointments';
} elseif (in_array($navAction, ['professional_appointments', 'professional_agenda', 'medical_tools'], true)) {
    $currentPage = 'pro_appointments';
} elseif (in_array($navAction, ['campaigns', 'campaign', 'manage_campaigns', 'campaign_create', 'campaign_edit', 'events', 'event', 'calendar', 'my_events', 'organized', 'event_create', 'event_edit', 'event_registrants'], true)) {
    $currentPage = 'events';   // M6 : toutes les pages Campagnes / Événements
} elseif (in_array($navAction, ['support_groups', 'support_group', 'post_edit', 'support_mine', 'support_capsules', 'support_futur'], true)) {
    $currentPage = 'community';   // M4 : groupes de soutien, capsule, futur moi
}
?>
<header class="header">
  <div class="container nav">
    <a class="logo" href="index.php?action=home"><img src="img/logo.svg" alt="" width="32" height="32"><span>Khotwa</span></a>
    <button class="burger" type="button" aria-label="Menu" data-nav-toggle>☰</button>
    <nav class="nav-links" id="nav-links">
      <a class="nav-link <?= active_class('home', $currentPage) ?>" href="index.php?action=home">Accueil</a>
      <?php if ($logged && $role === 'user'): ?>
        <a class="nav-link <?= active_class('dashboard', $currentPage) ?>" href="index.php?action=dashboard">Mon espace</a>
        <a class="nav-link <?= active_class('orientation', $currentPage) ?>" href="index.php?action=so_space">Smart Orientation</a>
        <a class="nav-link <?= active_class('medical_network', $currentPage) ?>" href="index.php?action=medical_network">Professionnels</a>
        <a class="nav-link <?= active_class('my_appointments', $currentPage) ?>" href="index.php?action=my_appointments">Mes rendez-vous</a>
        <a class="nav-link <?= active_class('m3', $currentPage) ?>" href="index.php?action=m3_index">Mon parcours</a>
        <a class="nav-link <?= active_class('academy', $currentPage) ?>" href="index.php?action=academy">Academy</a>
        <a class="nav-link <?= active_class('events', $currentPage) ?>" href="index.php?action=events">Événements</a>
        <a class="nav-link <?= active_class('community', $currentPage) ?>" href="index.php?action=support_groups">Communauté</a>
      <?php elseif ($logged && $role === 'professional'): ?>
        <a class="nav-link" href="index.php?action=medical_tools" title="Localisation du cabinet">Cabinet</a>
        <a class="nav-link <?= active_class('dashboard', $currentPage) ?>" href="index.php?action=dashboard">Mon espace</a>
        <a class="nav-link <?= active_class('orientation', $currentPage) ?>" href="index.php?action=so_space">Smart Orientation</a>
        <a class="nav-link <?= active_class('medical_network', $currentPage) ?>" href="index.php?action=medical_network">Professionnels</a>
        <a class="nav-link <?= active_class('pro_appointments', $currentPage) ?>" href="index.php?action=professional_appointments">Mes rendez-vous</a>
        <a class="nav-link <?= active_class('consultations', $currentPage) ?>" href="index.php?action=my_consultations">Mes consultations</a>
        <a class="nav-link <?= active_class('m3', $currentPage) ?>" href="index.php?action=m3_index">Mon parcours</a>
        <a class="nav-link <?= active_class('academy', $currentPage) ?>" href="index.php?action=academy">Academy</a>
        <a class="nav-link <?= active_class('events', $currentPage) ?>" href="index.php?action=events">Événements</a>
        <a class="nav-link <?= active_class('community', $currentPage) ?>" href="index.php?action=support_groups">Communauté</a>
      <?php elseif ($logged && $role === 'admin'): ?>
        <a class="nav-link <?= active_class('medical_network', $currentPage) ?>" href="index.php?action=medical_network">Professionnels</a>
        <a class="nav-link <?= active_class('academy', $currentPage) ?>" href="index.php?action=academy">Academy</a>
        <a class="nav-link <?= active_class('events', $currentPage) ?>" href="index.php?action=events">Événements</a>
        <a class="nav-link <?= active_class('community', $currentPage) ?>" href="index.php?action=support_groups">Communauté</a>
      <?php elseif (!$logged): ?>
        <a class="nav-link <?= active_class('orientation', $currentPage) ?>" href="index.php?action=so_intro">Autoévaluation</a>
        <a class="nav-link <?= active_class('medical_network', $currentPage) ?>" href="index.php?action=medical_network">Professionnels</a>
        <a class="nav-link <?= active_class('academy', $currentPage) ?>" href="index.php?action=academy">Academy</a>
        <a class="nav-link <?= active_class('events', $currentPage) ?>" href="index.php?action=events">Événements</a>
        <a class="nav-link <?= active_class('community', $currentPage) ?>" href="index.php?action=support_groups">Communauté</a>
        <a class="nav-link <?= active_class('register', $currentPage) ?>" href="index.php?action=register&amp;type=professional">Devenir partenaire</a>
      <?php endif; ?>
    </nav>
    <div class="nav-cta">
      <?php if ($logged): ?>
        <?php if ($role === 'admin'): ?><a class="btn btn-ghost" href="index.php?action=admin">Back Office</a><?php endif; ?>
        <a class="nav-link <?= active_class('profile', $currentPage) ?> nav-user" href="index.php?action=profile"><?= e(get_value($_SESSION, 'username')) ?></a>
        <?php if ($role === 'user'): ?><a class="btn btn-ghost" href="index.php?action=prendre_rdv">Prendre rendez-vous</a><?php endif; ?>
        <a class="btn btn-primary" href="index.php?action=logout">Déconnexion</a>
      <?php else: ?>
        <a class="btn btn-ghost <?= active_class('login', $currentPage) ?>" href="index.php?action=login">Connexion</a>
        <a class="btn btn-primary" href="index.php?action=register">S'inscrire</a>
      <?php endif; ?>
    </div>
  </div>
</header>
