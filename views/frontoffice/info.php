<?php $pageTitle = ucwords(str_replace("-", " ", $infoPage)); ?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e($pageTitle) ?> — KHOTWA</title><link rel="stylesheet" href="css/home-template.css"></head><body id="top"><?php include FRONT_INC . 'public_nav.php'; ?>
<?php include __DIR__ . '/info/' . $infoPage . '.php'; ?>
<?php include FRONT_INC . 'public_footer.php'; ?><script src="js/home-template.js"></script></body></html>