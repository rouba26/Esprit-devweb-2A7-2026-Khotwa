<?php
$pageTitle = 'Manage campaigns';
$comTab = 'organise';
require __DIR__ . '/_top.php';
?>
<section class="st-head is-row">
  <div><h1>Manage campaigns</h1><p class="mn-lead">Create and edit awareness campaigns. The status follows the dates.</p></div>
  <div class="or-acts">
    <a class="btn btn-primary" href="index.php?action=campaign_create">New campaign</a>
    <a class="or-link" href="index.php?action=organized">Events I organise</a>
  </div>
</section>
<?php if (!$campaigns): ?><div class="st-none"><h2>No campaign yet</h2><a class="btn btn-primary" href="index.php?action=campaign_create">Create a campaign</a></div><?php endif; ?>
<div class="com-rows">
  <?php foreach ($campaigns as $c): ?>
    <article class="com-row">
      <div class="com-row-main">
        <span class="com-state is-<?= e($c->getStatut()) ?>"><?= e(campaign_status_label($c->getStatut())) ?></span>
        <h2><a href="index.php?action=campaign&amp;id=<?= $c->getId() ?>"><?= e($c->getTitre()) ?></a></h2>
        <p class="com-meta"><?= e(fmt_date($c->getDateDebut())) ?> to <?= e(fmt_date($c->getDateFin())) ?>, <?= $c->getNbEvents() ?> event<?= $c->getNbEvents() === 1 ? '' : 's' ?></p>
        <div class="com-spots"><div class="com-meter is-gold" aria-hidden="true"><i style="width:<?= $c->getSupportPercent() ?>%"></i></div><span><?= $c->getNbSupports() ?> / <?= $c->getSupportGoal() ?> supporters</span></div>
      </div>
      <div class="com-row-actions"><a class="or-link" href="index.php?action=campaign_edit&amp;id=<?= $c->getId() ?>">Edit</a><a class="or-link" href="index.php?action=event_create&amp;campaign=<?= $c->getId() ?>">Add an event</a></div>
    </article>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
