<?php $pageTitle = 'Campagnes'; $currentPage = 'campaigns'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="">
<?php require_once FRONT_INC . 'spinner.php'; require_once FRONT_INC . 'navbar.php'; ?>
<main class="page">
  <?php render_flashes(); ?>
  <h1>Campagnes de sensibilisation</h1>
  <p class="hint">Des campagnes et des événements pour agir ensemble. <a href="index.php?action=events">Tous les événements</a> · <a href="index.php?action=calendar">Calendrier</a></p>
  <div class="filters-bar">
    <?php foreach (['' => 'Toutes', 'en_cours' => 'En cours', 'planifiee' => 'Planifiées', 'terminee' => 'Terminées'] as $k => $l): ?>
      <a class="btn btn-sm <?= $f === $k ? 'btn-primary' : '' ?>" href="index.php?action=campaigns<?= $k !== '' ? '&amp;statut=' . $k : '' ?>"><?= e($l) ?></a>
    <?php endforeach; ?>
  </div>
  <?php if (!$campaigns): ?><div class="panel center">Aucune campagne pour le moment.</div><?php endif; ?>
  <div class="grid-3">
    <?php foreach ($campaigns as $c): ?>
      <a class="card link ev-card" href="index.php?action=campaign&amp;id=<?= $c->getId() ?>">
        <?php if ($c->getImage()): ?><img class="campaign-img" src="<?= e(upload_url($c->getImage())) ?>" alt=""><?php endif; ?>
        <span><span class="badge cp-<?= e($c->getStatut()) ?>"><?= e(campaign_status_label($c->getStatut())) ?></span></span>
        <h3><?= e($c->getTitre()) ?></h3>
        <p class="hint"><?= e(fmt_date($c->getDateDebut())) ?> → <?= e(fmt_date($c->getDateFin())) ?></p>
        <p><?= e(mb_strimwidth((string) $c->getDescription(), 0, 120, '…')) ?></p>
        <p class="hint"><?= $c->getNbEvents() ?> événement(s)</p>
      </a>
    <?php endforeach; ?>
  </div>
</main>
<?php require_once FRONT_INC . 'footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
</body>
</html>
