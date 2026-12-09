<?php
// <head> of all the back office pages
$headTitle = 'Dashboard';
if (isset($pageTitle)) {
    $headTitle = $pageTitle;
}
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($headTitle . ' | Khotwa Admin') ?></title>
<link rel="icon" type="image/svg+xml" href="img/logo.svg">
<link rel="stylesheet" href="css/back.css">
<?php if (!empty($isOrientationPage)): ?>
<link rel="stylesheet" href="css/orientation-admin.css">
<?php endif; ?>
