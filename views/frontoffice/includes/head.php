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

<?php if (is_m5_page()): ?>
<!-- M5 · Prevention & Education -->
<link rel="stylesheet" href="css/m5.css">
<?php endif; ?>
