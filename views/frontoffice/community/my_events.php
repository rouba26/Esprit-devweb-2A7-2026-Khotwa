<?php $pageTitle = 'Mes événements'; $currentPage = 'events'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="">
<?php require_once FRONT_INC . 'spinner.php'; require_once FRONT_INC . 'navbar.php'; ?>
<main class="page">
  <?php render_flashes(); ?>
  <h1>Mes événements</h1>
  <p class="hint"><a href="index.php?action=events">← Découvrir d'autres événements</a></p>
  <h2>À venir</h2>
  <?php if (!$upcoming): ?><p class="hint">Aucune inscription à venir.</p><?php endif; ?>
  <div class="grid-3">
    <?php foreach ($upcoming as $e): ?>
      <div>
        <?php require __DIR__ . '/_event_card.php'; ?>
        <?php if ($e->getStatut() === 'annule'): ?>
          <div class="alert alert-error" style="margin-top:8px">Cet événement a été annulé par l'organisateur.</div>
        <?php else: ?>
          <form method="post" action="index.php?action=event_unregister" data-confirm="Annuler ton inscription ?" style="margin-top:8px">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $e->getId() ?>"><input type="hidden" name="from" value="list">
            <button class="btn btn-sm btn-danger" type="submit">Me désinscrire</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <section class="section-sm"><h2>Passés</h2>
    <?php if (!$past): ?><p class="hint">Rien pour le moment.</p><?php endif; ?>
    <div class="grid-3"><?php foreach ($past as $e): require __DIR__ . '/_event_card.php'; endforeach; ?></div>
  </section>
</main>
<?php require_once FRONT_INC . 'footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
</body>
</html>
