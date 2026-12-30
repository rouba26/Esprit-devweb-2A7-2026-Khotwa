<?php /* Attend : $event (null for a new one), $campaigns, $errors */
ad_open($event ? 'Edit “' . $event->getTitre() . '”' : 'Add an event', '', [], ['Events', ad_url('admin_events')]); ?>
<div class="box fm fm-flat"><?php render_errors($errors ?? []); ?>
  <form method="post" data-m6 data-keep novalidate action="<?= $event ? ad_url('admin_event_edit', ['id' => $event->getId()]) : ad_url('admin_event_create') ?>"><?= csrf_field() ?>
    <?php require __DIR__ . '/../../frontoffice/community/_event_fields.php'; ?>
    <div class="fm-end"><button class="btn btn-go" type="submit"><?= $event ? 'Save' : 'Add the event' ?></button><a class="btn" href="<?= ad_url('admin_events') ?>">Cancel</a></div>
  </form></div>
<?php ad_close(['js/community.js']); ?>
