<?php $pageTitle = 'Mes événements organisés'; $currentPage = 'events'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="">
<?php require_once FRONT_INC . 'spinner.php'; require_once FRONT_INC . 'navbar.php'; ?>
<main class="page">
  <?php render_flashes(); ?>
  <h1>Mes événements organisés</h1>
  <p><a class="btn btn-primary" href="index.php?action=event_create">+ Nouvel événement</a></p>
  <?php if (!$events): ?><div class="panel center">Tu n'as encore organisé aucun événement.</div><?php endif; ?>
  <?php foreach ($events as $e): $st = EventController::state($e); ?>
    <div class="panel">
      <span class="badge ev-<?= e($st) ?>"><?= e(event_state_label($st)) ?></span>
      <h2><a href="index.php?action=event&amp;id=<?= $e->getId() ?>"><?= e($e->getTitre()) ?></a></h2>
      <p class="hint"><?= e(fmt_date($e->getDateEvent())) ?> · <?= e(substr($e->getHeure(), 0, 5)) ?> · <?= e($e->getLieu()) ?> · <?= e($e->getCampaignTitre()) ?></p>
      <?php $pct = $e->getCapacite() > 0 ? (int) round($e->getNbInscrits() / $e->getCapacite() * 100) : 0; ?>
      <div class="meter"><i style="width:<?= min(100, $pct) ?>%"></i></div>
      <p class="hint"><?= $e->getNbInscrits() ?> / <?= $e->getCapacite() ?> inscrit(s) (<?= $pct ?> %)</p>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <?php if ($e->getStatut() === 'publie'): ?><a class="btn btn-sm" href="index.php?action=event_edit&amp;id=<?= $e->getId() ?>">Modifier</a><?php endif; ?>
        <a class="btn btn-sm" href="index.php?action=event_registrants&amp;id=<?= $e->getId() ?>">Inscrits</a>
        <a class="btn btn-sm" href="index.php?action=event_export&amp;id=<?= $e->getId() ?>">⬇ CSV</a>
        <?php if ($e->getStatut() === 'publie'): ?>
        <form method="post" action="index.php?action=event_cancel" data-confirm="Annuler cet événement ? Les inscrits seront prévenus.">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= $e->getId() ?>">
          <button class="btn btn-sm btn-danger" type="submit">Annuler l'événement</button>
        </form>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</main>
<?php require_once FRONT_INC . 'footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
</body>
</html>
