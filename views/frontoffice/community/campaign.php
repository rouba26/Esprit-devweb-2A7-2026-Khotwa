<?php $pageTitle = $campaign->getTitre(); $currentPage = 'events'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="">
<?php require_once FRONT_INC . 'spinner.php'; require_once FRONT_INC . 'navbar.php'; ?>
<main class="page">
  <?php render_flashes(); ?>
  <p class="hint"><a href="index.php?action=campaigns">← Toutes les campagnes</a></p>
  <div class="panel">
    <?php if ($campaign->getImage()): ?><img class="campaign-img" src="<?= e(upload_url($campaign->getImage())) ?>" alt=""><?php endif; ?>
    <span class="badge cp-<?= e($campaign->getStatut()) ?>"><?= e(campaign_status_label($campaign->getStatut())) ?></span>
    <h1><?= e($campaign->getTitre()) ?></h1>
    <p class="hint"><?= e(fmt_date($campaign->getDateDebut())) ?> → <?= e(fmt_date($campaign->getDateFin())) ?></p>
    <p><?= nl2br(e($campaign->getDescription() ?? '')) ?></p>
  </div>
  <h2>Événements de la campagne</h2>
  <?php if (!$events): ?><p class="hint">Aucun événement pour le moment.</p><?php endif; ?>
  <div class="grid-3"><?php foreach ($events as $e): require __DIR__ . '/_event_card.php'; endforeach; ?></div>
</main>
<?php require_once FRONT_INC . 'footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
</body>
</html>
