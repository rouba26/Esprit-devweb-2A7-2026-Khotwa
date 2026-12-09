<?php /* attend : $e (EventModel) */ $st = EventController::state($e); ?>
<a class="card link ev-card" href="index.php?action=event&amp;id=<?= $e->getId() ?>">
  <span><span class="badge ev-<?= e($st) ?>"><?= e(event_state_label($st)) ?></span></span>
  <h3><?= e($e->getTitre()) ?></h3>
  <p class="hint"><?= e(fmt_date($e->getDateEvent())) ?> · <?= e(substr($e->getHeure(), 0, 5)) ?> · <?= e($e->getVille() ?: $e->getLieu()) ?></p>
  <p class="hint"><?= e($e->getCampaignTitre()) ?> · <?= max(0, $e->getCapacite() - $e->getNbInscrits()) ?> place(s) restante(s)</p>
</a>
