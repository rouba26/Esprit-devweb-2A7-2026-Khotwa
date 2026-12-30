<?php
$pageTitle = 'Events I organise';
$comTab = 'organise';
require __DIR__ . '/_top.php';
?>
<section class="st-head is-row">
  <div><h1>Events I organise</h1><p class="mn-lead">Create events inside a campaign, follow registrations and export the list.</p></div>
  <div class="or-acts">
    <a class="btn btn-primary" href="index.php?action=event_create">New event</a>
    <a class="or-link" href="index.php?action=manage_campaigns">Manage campaigns</a>
  </div>
</section>
<?php if (!$events): ?>
  <div class="st-none"><h2>No event yet</h2><p>Your first event can be a small workshop or an online talk.</p><a class="btn btn-primary" href="index.php?action=event_create">Create an event</a></div>
<?php endif; ?>
<div class="com-rows">
  <?php foreach ($events as $e): $st = EventController::state($e); $pct = $e->getCapacite() > 0 ? min(100, (int) round($e->getNbInscrits() / $e->getCapacite() * 100)) : 0; ?>
    <article class="com-row is-<?= e($st) ?>">
      <div class="st-stub" aria-hidden="true"><span><?= e(date('M', strtotime($e->getDateEvent()))) ?></span><strong><?= e(date('j', strtotime($e->getDateEvent()))) ?></strong></div>
      <div class="com-row-main">
        <div class="com-event-tags"><span class="com-state is-<?= e($st) ?>"><?= e(event_state_label($st)) ?></span><span class="com-format<?= $e->isOnline() ? ' is-online' : '' ?>"><?= $e->isOnline() ? 'Online' : 'In person' ?></span></div>
        <h2><a href="index.php?action=event&amp;id=<?= $e->getId() ?>"><?= e($e->getTitre()) ?></a></h2>
        <p class="com-meta"><?= e(substr($e->getHeure(), 0, 5)) ?>, <?= e(com_place($e)) ?>, <?= e($e->getCampaignTitre()) ?></p>
        <div class="com-spots"><div class="com-meter" aria-hidden="true"><i style="width:<?= $pct ?>%"></i></div><span><?= $e->getNbInscrits() ?> / <?= $e->getCapacite() ?> registered</span></div>
      </div>
      <div class="com-row-actions">
        <?php if ($e->getStatut() === 'publie'): ?><a class="or-link" href="index.php?action=event_edit&amp;id=<?= $e->getId() ?>">Edit</a><?php endif; ?>
        <a class="or-link" href="index.php?action=event_registrants&amp;id=<?= $e->getId() ?>">Registrants</a>
        <a class="or-link" href="index.php?action=event_export&amp;id=<?= $e->getId() ?>">Export CSV</a>
        <?php if ($e->getStatut() === 'publie' && $st !== 'passe'): ?>
          <form method="post" action="index.php?action=event_cancel" data-confirm="Cancel this event? Members who registered will see it as cancelled.">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $e->getId() ?>">
            <button class="or-link" type="submit">Cancel the event</button>
          </form>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
