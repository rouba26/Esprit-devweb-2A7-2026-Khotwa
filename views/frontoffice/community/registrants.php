<?php
$pageTitle = 'Registrants';
$comTab = 'organise';
require __DIR__ . '/_top.php';
?>
<section class="com-form-card">
  <a class="or-link" href="index.php?action=organized">Events I organise</a>
  <?php require __DIR__ . '/_registrants.php'; ?>
  <a class="btn btn-primary" href="index.php?action=event_export&amp;id=<?= $e->getId() ?>">Export as CSV</a>
</section>
<?php require __DIR__ . '/_bottom.php'; ?>
