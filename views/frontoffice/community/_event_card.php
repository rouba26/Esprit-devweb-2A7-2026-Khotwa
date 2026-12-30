<?php /* expects: $e (EventModel); optional $registeredIds (int[]) */
$st = EventController::state($e);
$left = max(0, $e->getCapacite() - $e->getNbInscrits());
$fill = $e->getCapacite() > 0 ? min(100, (int) round($e->getNbInscrits() / $e->getCapacite() * 100)) : 0;
$when = com_when($e);
$isMine = in_array($e->getId(), $registeredIds ?? [], true) && in_array($st, ['ouvert', 'complet'], true);
$ts = strtotime($e->getDateEvent());
?>
<article class="st-ticket is-<?= e($st) ?><?= $e->isOnline() ? ' is-online' : '' ?>">
  <div class="st-stub" aria-hidden="true"><span><?= e(date('M', $ts)) ?></span><strong><?= e(date('j', $ts)) ?></strong><small><?= e(date('D', $ts)) ?></small></div>
  <div class="st-body">
    <h3><a href="index.php?action=event&amp;id=<?= $e->getId() ?>"><?= e($e->getTitre()) ?></a></h3>
    <p><?= e(date('l j F', $ts)) ?> at <?= e(substr($e->getHeure(), 0, 5)) ?><br><?= $e->isOnline() ? 'Online' : e(com_place($e)) ?></p>
    <p class="st-camp"><?= e($e->getCampaignTitre()) ?></p>
    <?php if ($st === 'ouvert' || $st === 'complet'): ?><p class="st-left"><strong><?= $left > 0 ? ($left <= 5 ? 'Only ' . $left . ($left === 1 ? ' place' : ' places') . ' left' : $left . ' places left') : 'Full' ?></strong><?= $when !== '' ? '<span>' . e($when) . '</span>' : '' ?></p>
    <?php else: ?><p class="st-left"><strong><?= e(event_state_label($st)) ?></strong></p><?php endif; ?>
    <?php if ($isMine): ?><b class="st-going">I'm going</b><?php endif; ?>
  </div>
</article>
