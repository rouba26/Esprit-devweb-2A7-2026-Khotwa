<?php $pageTitle = 'Gestion des campagnes'; $currentPage = 'campaigns'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="">
<?php require_once FRONT_INC . 'spinner.php'; require_once FRONT_INC . 'navbar.php'; ?>
<main class="page">
  <?php render_flashes(); ?>
  <h1>Gestion des campagnes</h1>
  <p>Crée et modifie les campagnes de sensibilisation.</p>
  <p><a class="btn btn-primary" href="index.php?action=campaign_create">+ Nouvelle campagne</a></p>
  <?php if (!$campaigns): ?><div class="panel center">Aucune campagne pour le moment.</div><?php endif; ?>
  <div class="grid-3">
    <?php foreach ($campaigns as $c): ?>
      <article class="card ev-card">
        <?php if ($c->getImage()): ?><img class="campaign-img" src="<?= e(upload_url($c->getImage())) ?>" alt=""><?php endif; ?>
        <span><span class="badge cp-<?= e($c->getStatut()) ?>"><?= e(campaign_status_label($c->getStatut())) ?></span></span>
        <h3><a href="index.php?action=campaign&amp;id=<?= $c->getId() ?>"><?= e($c->getTitre()) ?></a></h3>
        <p class="hint"><?= e(fmt_date($c->getDateDebut())) ?> → <?= e(fmt_date($c->getDateFin())) ?></p>
        <p><?= e(mb_strimwidth((string) $c->getDescription(), 0, 120, '…')) ?></p>
        <p class="hint"><?= $c->getNbEvents() ?> événement(s)</p>
        <p><a class="btn btn-sm" href="index.php?action=campaign_edit&amp;id=<?= $c->getId() ?>">Modifier</a></p>
      </article>
    <?php endforeach; ?>
  </div>
</main>
<?php require_once FRONT_INC . 'footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
</body>
</html>
