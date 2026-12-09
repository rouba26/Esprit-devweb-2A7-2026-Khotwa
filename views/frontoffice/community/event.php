<?php $pageTitle = $e->getTitre(); $currentPage = 'events'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="">
<?php require_once FRONT_INC . 'spinner.php'; require_once FRONT_INC . 'navbar.php'; ?>
<?php $st = EventController::state($e); $logged = UserController::isAuthenticated(); $left = max(0, $e->getCapacite() - $e->getNbInscrits()); ?>
<main class="page narrow-lg">
  <?php render_flashes(); ?>
  <p class="hint"><a href="index.php?action=campaign&amp;id=<?= $e->getCampaignId() ?>">← <?= e($e->getCampaignTitre()) ?></a></p>
  <div class="panel">
    <span class="badge ev-<?= e($st) ?>"><?= e(event_state_label($st)) ?></span>
    <h1><?= e($e->getTitre()) ?></h1>
    <?php if ($st === 'annule'): ?><div class="alert alert-error">Cet événement a été annulé par l'organisateur.</div><?php endif; ?>
    <?php if ($registered && $days === 1 && $st === 'ouvert'): ?><div class="alert alert-warning">Rappel : cet événement a lieu demain à <?= e(substr($e->getHeure(), 0, 5)) ?>.</div><?php endif; ?>
    <table class="info">
      <tr><th>Date</th><td><?= e(fmt_date($e->getDateEvent())) ?><?php if ($days > 0 && $st !== 'annule'): ?> <small>· dans <?= $days ?> jour(s)</small><?php elseif ($days === 0 && $st !== 'annule'): ?> <small>· aujourd'hui</small><?php endif; ?></td></tr>
      <tr><th>Heure</th><td><?= e(substr($e->getHeure(), 0, 5)) ?></td></tr>
      <tr><th>Lieu</th><td><?= e($e->getLieu()) ?><?= $e->getVille() ? ', ' . e($e->getVille()) : '' ?>
        · <a href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(urlencode($e->getLieu() . ' ' . (string) $e->getVille())) ?>" target="_blank" rel="noopener noreferrer">Voir sur la carte</a></td></tr>
      <tr><th>Organisateur</th><td><?= e($e->getOrganisateurNom()) ?></td></tr>
      <tr><th>Places</th><td><?= $e->getNbInscrits() ?> / <?= $e->getCapacite() ?> <?= $left > 0 ? '· ' . $left . ' restante(s)' : '· Complet' ?></td></tr>
    </table>
    <p><?= nl2br(e($e->getDescription() ?? '')) ?></p>

    <?php if ($registered): ?>
      <div class="alert alert-success">Tu es inscrit(e)<?= $st === 'ouvert' ? ', ' . $left . ' place(s) restante(s)' : '' ?>.</div>
      <?php if ($st === 'ouvert' || $st === 'complet'): ?>
      <form method="post" action="index.php?action=event_unregister" data-confirm="Annuler ton inscription ?">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $e->getId() ?>">
        <button class="btn btn-danger" type="submit">Annuler mon inscription</button>
      </form>
      <?php endif; ?>
    <?php elseif ($st === 'ouvert'): ?>
      <?php if ($logged): ?>
        <form method="post" action="index.php?action=event_register">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= $e->getId() ?>">
          <button class="btn btn-primary" type="submit">S'inscrire</button>
        </form>
      <?php else: ?>
        <a class="btn btn-primary" href="index.php?action=event_login&amp;id=<?= $e->getId() ?>">S'inscrire</a>
        <p class="hint">Un compte est nécessaire : tu reviendras ici après la connexion.</p>
      <?php endif; ?>
    <?php elseif ($st === 'complet'): ?><div class="alert alert-warning">Complet : il n'y a plus de place.</div>
    <?php elseif ($st === 'passe'): ?><p class="hint">Les inscriptions sont fermées (événement passé).</p>
    <?php endif; ?>

    <?php if ($canManage): ?>
      <hr style="margin:24px 0;border:0;border-top:1px solid var(--line)">
      <a class="btn btn-sm" href="index.php?action=event_edit&amp;id=<?= $e->getId() ?>">Modifier</a>
      <a class="btn btn-sm" href="index.php?action=event_registrants&amp;id=<?= $e->getId() ?>">Inscrits</a>
    <?php endif; ?>
  </div>
</main>
<?php require_once FRONT_INC . 'footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
</body>
</html>
