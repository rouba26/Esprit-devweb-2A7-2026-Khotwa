<?php
$pageTitle = 'Campaigns';
$comTab = 'campaigns';
require __DIR__ . '/_top.php';
$filters = ['' => 'All', 'en_cours' => 'Ongoing', 'planifiee' => 'Coming up', 'terminee' => 'Finished'];
?>
<header class="st-head"><h1>Look what is on the wall</h1><p class="mn-lead">Each poster is a campaign with its own events. Put your sticker on the ones you support, it encourages the people who organise them.</p>
  <nav class="st-pick" aria-label="Campaign status"><?php foreach ($filters as $k => $l): ?><a href="index.php?action=campaigns<?= $k !== '' ? '&amp;statut=' . $k : '' ?>"<?= $f === $k ? ' aria-current="true"' : '' ?>><?= e($l) ?></a><?php endforeach; ?></nav></header>
<?php if (!$campaigns): ?>
  <div class="st-none"><h2>No poster here for now</h2><p>New campaigns go up as soon as they are planned.</p><a class="btn btn-primary" href="index.php?action=campaigns">See all the posters</a></div>
<?php else: ?>
  <div class="st-wall">
    <?php foreach ($campaigns as $c): $supportFrom = 'list'; ?>
      <article class="st-poster p<?= $c->getId() % 4 ?> is-<?= e($c->getStatut()) ?>">
        <a href="index.php?action=campaign&amp;id=<?= $c->getId() ?>"><?php if ($c->getImage()): ?><img src="<?= e(upload_url($c->getImage())) ?>" alt=""><?php endif; ?>
          <h2><?= e($c->getTitre()) ?></h2>
          <p><?= e(mb_strimwidth((string) $c->getDescription(), 0, 150, '…')) ?></p>
          <p class="st-dates"><strong><?= e(date('j M', strtotime($c->getDateDebut()))) ?> to <?= e(date('j M Y', strtotime($c->getDateFin()))) ?></strong><?= com_span($c) !== '' ? com_span($c) : e(campaign_status_label($c->getStatut())) ?>, <?= $c->getNbEvents() ?> <?= $c->getNbEvents() === 1 ? 'event' : 'events' ?></p></a>
        <?php require __DIR__ . '/_support.php'; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/_bottom.php'; ?>
