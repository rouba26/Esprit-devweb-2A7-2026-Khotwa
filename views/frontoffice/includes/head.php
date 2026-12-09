<?php
// <head> of the pages of the user space
$headTitle = 'Accueil';
if (isset($pageTitle)) {
    $headTitle = $pageTitle;
}
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($headTitle . ' | Khotwa') ?></title>
<meta name="description" content="Khotwa : prévenir, orienter et accompagner. Ose le premier pas.">
<link rel="icon" type="image/svg+xml" href="img/logo.svg">
<link rel="stylesheet" href="css/front.css">
<?php if (!empty($isOrientationPage)): ?>
<link rel="stylesheet" href="<?= so_asset('css/orientation.css') ?>">
<?php endif; ?>
<?php if (is_m6_page()): ?>
<!-- M6 · Awareness & Community : campagnes, événements, calendrier -->
<link rel="stylesheet" href="css/m6.css">
<?php endif; ?>
<?php if (is_m5_page()): ?>
<!-- M5 · Prevention & Education : styles Academy / leçons / quiz / mini-jeux -->
<link rel="stylesheet" href="css/m5.css">
<?php endif; ?>
<?php if (is_m2_page()): ?>
<!-- M2 · Medical Network : styles et scripts propres aux pages rendez-vous / professionnels -->
<link rel="stylesheet" href="css/m2-front.css">
<link rel="stylesheet" href="css/smart-health.css"><link rel="stylesheet" href="css/ux-v9.css"><script defer src="js/ux-v9.js"></script>
<script defer src="js/smart-health.js"></script>
<link rel="stylesheet" href="css/reminders.css">
<script defer src="js/reminders.js"></script>
<?php endif; ?>
