<?php
$pageTitle = $e->getTitre();
$comTab = 'events';
require __DIR__ . '/_top.php';
$st = EventController::state($e);
$logged = UserController::isAuthenticated();
$left = max(0, $e->getCapacite() - $e->getNbInscrits());
$fill = $e->getCapacite() > 0 ? min(100, (int) round($e->getNbInscrits() / $e->getCapacite() * 100)) : 0;
$ts = strtotime($e->getDateEvent() . ' ' . $e->getHeure());
$upcoming = in_array($st, ['ouvert', 'complet'], true);
?>
<a class="or-link" href="index.php?action=events">All events</a>
<article class="st-big is-<?= e($st) ?>">
  <div class="st-main">
    <p class="or-hand"><a href="index.php?action=campaign&amp;id=<?= $e->getCampaignId() ?>"><?= e($e->getCampaignTitre()) ?></a></p>
    <h1><?= e($e->getTitre()) ?></h1>
    <?php if ($st === 'annule'): ?><div class="alert alert-error">This event was cancelled by the organiser.</div><?php endif; ?>
    <?php if ($registered && $days === 1 && $st === 'ouvert'): ?><div class="alert alert-warning">Reminder: it is tomorrow at <?= e(substr($e->getHeure(), 0, 5)) ?>.</div><?php endif; ?>
    <dl><div><dt>When</dt><dd><?= e(date('l j F Y', $ts)) ?> at <?= e(date('H:i', $ts)) ?></dd></div>
      <div><dt>Where</dt><dd><?= $e->isOnline() ? e($e->getLieu() ?: 'Online') : e($e->getLieu()) . ($e->getVille() ? ', ' . e($e->getVille()) : '') ?><?php if (!$e->isOnline()): ?><br><a href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(urlencode($e->getLieu() . ' ' . (string) $e->getVille())) ?>" target="_blank" rel="noopener noreferrer">Open in Google Maps</a><?php endif; ?></dd></div>
      <div><dt>With</dt><dd><?= e($e->getOrganisateurNom()) ?></dd></div>
      <?php if ($registered): ?><div><dt>Ticket for</dt><dd class="or-hand"><?= e((string) ($_SESSION['username'] ?? '')) ?></dd></div><?php endif; ?></dl>
    <?php if ($registered): ?><b class="st-going">I'm going</b><?php endif; ?>
  </div>
  <div class="st-tear" aria-label="Registration">
    <?php if ($upcoming): ?>
      <div class="com-countdown" data-countdown="<?= e(date('Y-m-d\TH:i:s', $ts)) ?>" aria-live="off"><p>Starts in</p>
        <div class="com-cd"><div><strong data-cd="d"><?= max(0, $days) ?></strong><span>days</span></div><div><strong data-cd="h">0</strong><span>hours</span></div><div><strong data-cd="m">0</strong><span>min</span></div><div><strong data-cd="s">0</strong><span>sec</span></div></div></div>
      <div class="com-meter" aria-hidden="true"><i style="width:<?= $fill ?>%"></i></div>
      <p><?= $left > 0 ? '<strong>' . $left . '</strong> of ' . $e->getCapacite() . ' places left' : '<strong>Full</strong>, no places left' ?></p>
    <?php endif; ?>
    <?php if ($st === 'ouvert' && !$registered): ?>
      <?php if ($logged): ?><form method="post" action="index.php?action=event_register"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $e->getId() ?>"><button class="btn btn-primary" type="submit">Take my ticket</button></form>
      <?php else: ?><a class="btn btn-primary" href="index.php?action=event_login&amp;id=<?= $e->getId() ?>">Take my ticket</a><?php endif; ?>
    <?php elseif ($st === 'complet' && !$registered): ?><p>Have a look at the other events of the campaign.</p>
    <?php elseif ($st === 'passe'): ?><p>This event is over.</p><?php endif; ?>
    <?php if ($registered && $upcoming): ?><button type="button" class="btn btn-primary" data-print-ticket hidden>Print my ticket</button><?php endif; ?>
    <?php if ($st !== 'annule' && $st !== 'passe'): ?><a class="or-link" href="index.php?action=event_ics&amp;id=<?= $e->getId() ?>">Add to my calendar</a><button type="button" class="or-link" data-share="<?= e($e->getTitre()) ?>" hidden>Share</button><?php endif; ?>
    <?php if ($registered && $upcoming): ?><form method="post" action="index.php?action=event_unregister" data-confirm="Cancel your registration?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $e->getId() ?>"><button class="or-link" type="submit">Give my ticket back</button></form><?php endif; ?>
  </div>
</article>
<div class="com-desc st-about"><h2>What will happen</h2><p><?= nl2br(e($e->getDescription() ?: 'The organiser has not written a description yet.')) ?></p></div>
<?php if ($canManage): ?><div class="or-slip"><strong>You organise this event</strong><span class="or-acts"><a class="or-link" href="index.php?action=event_edit&amp;id=<?= $e->getId() ?>">Edit</a><a class="or-link" href="index.php?action=event_registrants&amp;id=<?= $e->getId() ?>">Who is coming</a></span></div><?php endif; ?>
<?php require __DIR__ . '/_bottom.php'; ?>
