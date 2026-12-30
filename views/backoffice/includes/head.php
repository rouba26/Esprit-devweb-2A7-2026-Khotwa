<?php /* Top of every back office page: head, menu, page header, tabs, messages.
   The page sets $pageTitle and, if needed, $pageIntro (what is managed here), $pageActions [[label, link, 'go' or '']], $pageBack [label, link]. */
[$adKey, $adTab] = ad_here(); $adNav = ad_nav(); $adWait = ad_waiting(); $adSection = $adNav[$adKey]; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($pageTitle) ?> | KHOTWA back office</title>
<link rel="icon" type="image/svg+xml" href="img/khotwa-mark.svg?v=3">
<link rel="stylesheet" href="<?= so_asset('css/admin.css') ?>">
</head>
<body class="ad">
<?php require __DIR__ . '/sidebar.php'; ?>
<div class="ad-main">
  <header class="ph">
    <?php if (!empty($pageBack)): ?><a class="ph-back" href="<?= $pageBack[1] ?>"><?= e($pageBack[0]) ?></a><?php elseif ($adSection[2]): ?><p class="ph-mod"><?= e($adSection[0]) ?></p><?php endif; ?>
    <div class="ph-row"><h1><?= e($pageTitle) ?></h1>
      <?php if (!empty($pageActions)): ?><div class="ph-do"><?php foreach ($pageActions as $x): ?><a class="btn<?= ($x[2] ?? '') === 'go' ? ' btn-go' : '' ?>" href="<?= $x[1] ?>"><?= e($x[0]) ?></a><?php endforeach; ?></div><?php endif; ?></div>
    <?php if (!empty($pageIntro)): ?><p class="ph-in"><?= e($pageIntro) ?></p><?php endif; ?>
    <?php if (count($adSection[3]) > 1): ?>
    <nav class="tabs" aria-label="<?= e($adSection[0]) ?>"><?php foreach ($adSection[3] as $a => $p): ?><a href="<?= ad_url($a) ?>"<?= $a === $adTab ? ' aria-current="page"' : '' ?>><?= e($p[0]) ?><?php if (!empty($adWait[$a])): ?> <b class="cnt"><?= $adWait[$a] ?><span class="sr"> waiting</span></b><?php endif; ?></a><?php endforeach; ?></nav>
    <?php endif; ?>
  </header>
  <main class="pc" id="main">
    <?php render_flashes(); ?>
