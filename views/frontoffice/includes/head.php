<?php
// <head> of the pages of the user space
$headTitle = 'Home';
if (isset($pageTitle)) {
    $headTitle = $pageTitle;
}
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($headTitle . ' | Khotwa') ?></title>
<meta name="description" content="Khotwa: prevent, guide and support. Dare to take the first step.">
<?php if (!empty($homeLook)): ?><link rel="icon" type="image/svg+xml" href="img/khotwa-mark.svg?v=3"><script src="js/khotwa-tier.js?v=1"></script><?php else: ?><link rel="icon" type="image/svg+xml" href="img/logo.svg?v=4"><?php endif; ?>
<link rel="stylesheet" href="css/front.css">
<link rel="stylesheet" href="css/nav-groups.css?v=3">
<?php if (!empty($homeLook)): ?>
<!-- pages with the home look (account pages, self-assessment start): same header, footer and moving background as the home page -->
<link rel="stylesheet" href="css/home-template.css?v=60">
<?php endif; ?>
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
<?php if (!empty($homeLook)): ?>
<!-- KHOTWA v2 "Al-Bab": shared identity layer, loaded last so it re-tokens every module -->
<link rel="stylesheet" href="css/khotwa-v2.css?v=22">
<?php endif; ?>
<?php if ((!empty($isOrientationPage) || !empty($place)) && !empty($homeLook)): ?>
<link rel="stylesheet" href="<?= so_asset('css/khotwa-orientation.css') ?>">
<?php endif; ?>
<?php if (!empty($place)): ?>
<!-- the place of this module: hallway, garden, living room, library, street -->
<link rel="stylesheet" href="<?= so_asset('css/khotwa-places.css') ?>">
<link rel="stylesheet" href="<?= so_asset('css/place-' . $place . '.css') ?>">
<?php if (!empty($pageStyle)): ?><link rel="stylesheet" href="<?= so_asset($pageStyle) ?>"><?php endif; ?>
<?php endif; ?>
