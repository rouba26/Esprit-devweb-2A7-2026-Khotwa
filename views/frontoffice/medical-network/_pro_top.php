<?php
// Shared top of the professional pages (home look + tab menu). Set $pageTitle and $proTab before including.
$currentPage = 'medical_network';
$homeLook = true;
$place = 'medical';
$proLinks = [
    'space'         => ['dashboard', 'My space'],
    'agenda'        => ['professional_agenda', 'Agenda'],
    'requests'      => ['professional_appointments', 'Requests'],
    'consultations' => ['my_consultations', 'Consultations'],
    'location'      => ['medical_tools', 'Practice location'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require_once FRONT_INC . 'head.php'; ?>
<?php if (!empty($proMap)): ?><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css"><?php endif; ?>
<link rel="stylesheet" href="css/medical-tools.css"><link rel="stylesheet" href="css/pro-pages.css?v=2">
</head>
<body id="top" class="acct pl pl-reception">
<?php require_once FRONT_INC . 'public_nav.php'; ?>
<main class="mn pp kh-medical" id="main">
  <nav class="pp-tabs" aria-label="Professional space">
    <?php foreach ($proLinks as $key => [$tabAct, $tabLabel]): ?>
      <a href="index.php?action=<?= $tabAct ?>"<?= ($proTab ?? '') === $key ? ' aria-current="page"' : '' ?>><?= e($tabLabel) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php render_flashes(); ?>
