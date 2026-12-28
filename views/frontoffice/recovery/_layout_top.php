<?php
$pageTitle = $pageTitle ?? 'Recovery Journey';
$currentPage = 'm3';
// every My journey page uses the home look (same header, footer and moving background)
$homeLook = true;
$place = $place ?? 'journey';
$isJourneyHome = $isJourneyHome ?? false;
?>
<!doctype html><html lang="en"><head><link rel="stylesheet" href="css/m3.css"><?php /* the place comes last */ ?><?php foreach (($journeyCss ?? []) as $css): ?><link rel="stylesheet" href="<?= e($css) ?>"><?php endforeach; ?><?php require __DIR__.'/../includes/head.php'; ?></head>
<body id="top" class="acct pl pl-garden">
<?php $navTrack = 'khotwa-island'; $navLevel = .20; /* a beach song, no piano */ require __DIR__.'/../includes/public_nav.php'; ?>
<main id="main" class="m3-wrap m3-home<?= $isJourneyHome ? ' jr' : '' ?>">
<?php if (!$isJourneyHome): ?>
<div class="m3-heading jr-subhead"><div><a class="pf-link jr-back" href="index.php?action=m3_index">My journey</a><h1><?= e($pageTitle) ?></h1></div></div>
<?php endif; ?>
<?php render_flashes(); ?>
