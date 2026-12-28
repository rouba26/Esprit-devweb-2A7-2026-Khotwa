<?php
/* Shared top of every Emotional & Social Support page: a living room in the evening (css/place-support.css).
   Expects $pageTitle and $supTab (space, calm, groups, capsules, futur, mine). */
$homeLook = true;
$place = 'support';
$currentPage = 'community';
$supTab = $supTab ?? '';
$supLinks = [
    'space'    => ['support_space', 'My little light'],
    'calm'     => ['support_calm', 'Calm corner'],
    'groups'   => ['support_groups', 'Circles'],
    'capsules' => ['support_capsules', 'Letters'],
    'mes_mots' => ['mes_mots', 'My Words'],
    'futur'    => ['support_futur', 'My staircase'],
    'mine'     => ['support_mine', 'My messages'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head><?php require_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="acct pl pl-room<?= $supTab === 'calm' ? ' is-dim' : '' ?>">
<?php require_once FRONT_INC . 'public_nav.php'; ?>
<main class="sup" id="main">
  <nav class="pp-tabs sup-tabs" aria-label="Emotional and social support">
    <?php foreach ($supLinks as $key => [$tabAct, $tabLabel]): ?><a href="index.php?action=<?= $tabAct ?>"<?= $supTab === $key ? ' aria-current="page"' : '' ?>><?= e($tabLabel) ?></a><?php endforeach; ?>
  </nav>
  <?php render_flashes(); ?>
