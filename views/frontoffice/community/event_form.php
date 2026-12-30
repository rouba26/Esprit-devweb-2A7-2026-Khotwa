<?php
$editing = $event !== null;
$pageTitle = $editing ? 'Edit an event' : 'New event';
$comTab = 'organise';
$comScripts = ['js/community.js'];
require __DIR__ . '/_top.php';
?>
<section class="com-form-card">
  <a class="or-link" href="index.php?action=organized">Events I organise</a>
  <h1><?= e($pageTitle) ?></h1>
  <?php render_errors($errors ?? []); ?>
  <form method="post" class="com-form" action="index.php?action=<?= $editing ? 'event_edit&amp;id=' . $event->getId() : 'event_create' ?>" data-m6 novalidate>
    <?= csrf_field() ?>
    <?php require __DIR__ . '/_event_fields.php'; ?>
    <button class="btn btn-primary" type="submit"><?= $editing ? 'Save the changes' : 'Create the event' ?></button>
  </form>
</section>
<?php require __DIR__ . '/_bottom.php'; ?>
