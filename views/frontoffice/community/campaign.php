<?php
$pageTitle = $campaign->getTitre();
$comTab = 'campaigns';
require __DIR__ . '/_top.php';
$c = $campaign;
$supportFrom = 'page';
$upcoming = array_values(array_filter($events, fn($e) => in_array(EventController::state($e), ['ouvert', 'complet'], true)));
$others = array_values(array_filter($events, fn($e) => !in_array(EventController::state($e), ['ouvert', 'complet'], true)));
?>
<div class="st-one">
  <article class="st-poster is-large p<?= $c->getId() % 4 ?> is-<?= e($c->getStatut()) ?>">
    <?php if ($c->getImage()): ?><img src="<?= e(upload_url($c->getImage())) ?>" alt=""><?php endif; ?>
    <h1><?= e($c->getTitre()) ?></h1>
    <p class="st-dates"><strong><?= e(date('j F', strtotime($c->getDateDebut()))) ?> to <?= e(date('j F Y', strtotime($c->getDateFin()))) ?></strong><?= com_span($c) !== '' ? com_span($c) : e(campaign_status_label($c->getStatut())) ?></p>
  </article>
  <div><a class="or-link" href="index.php?action=campaigns">All the posters</a>
    <div class="com-desc"><?= nl2br(e($c->getDescription() ?? '')) ?></div>
    <?php require __DIR__ . '/_support.php'; ?>
    <button type="button" class="or-link" data-share="<?= e($c->getTitre()) ?>" hidden>Share this campaign</button></div>
</div>

<h2 class="com-h2">Events of this campaign</h2>
<?php if (!$upcoming): ?><p class="pl-small">No upcoming event in this campaign for now.</p><?php endif; ?>
<div class="st-tickets"><?php foreach ($upcoming as $e): require __DIR__ . '/_event_card.php'; endforeach; ?></div>
<?php if ($others): ?>
  <h2 class="com-h2">Past or cancelled</h2>
  <div class="st-tickets is-past"><?php foreach ($others as $e): require __DIR__ . '/_event_card.php'; endforeach; ?></div>
<?php endif; ?>
<?php require __DIR__ . '/_bottom.php'; ?>
