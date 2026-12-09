<?php $pageTitle = 'Événements'; $currentPage = 'events'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="">
<?php require_once FRONT_INC . 'spinner.php'; require_once FRONT_INC . 'navbar.php'; ?>
<main class="page">
  <?php render_flashes(); ?>
  <h1>Événements</h1>
  <p class="hint"><a href="index.php?action=campaigns">Campagnes</a> · <a href="index.php?action=calendar">Calendrier</a><?php if (UserController::isAuthenticated()): ?> · <a href="index.php?action=my_events">Mes événements</a><?php endif; ?></p>
  <?php /* Intégration : outils organisateur (dans M6 ils étaient dans la navbar du professionnel) */ if (in_array($_SESSION['role'] ?? '', ['professional', 'admin'], true)): ?><p><a class="btn btn-ghost btn-sm" href="index.php?action=organized">Mes événements organisés</a> <a class="btn btn-ghost btn-sm" href="index.php?action=manage_campaigns">Gérer les campagnes</a></p><?php endif; ?>
  <form class="filters-bar" method="get" action="index.php">
    <input type="hidden" name="action" value="events">
    <select name="campaign"><option value="">Toutes les campagnes</option>
      <?php foreach ($campaigns as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $f['campaign'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['titre']) ?></option><?php endforeach; ?></select>
    <select name="ville"><option value="">Toutes les villes</option>
      <?php foreach ($villes as $v): ?><option <?= $f['ville'] === $v ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
    <select name="when">
      <option value="a_venir" <?= $f['when'] === 'a_venir' ? 'selected' : '' ?>>À venir</option>
      <option value="passes" <?= $f['when'] === 'passes' ? 'selected' : '' ?>>Passés (archives)</option>
      <option value="tous" <?= $f['when'] === 'tous' ? 'selected' : '' ?>>Tous</option></select>
    <button class="btn btn-primary" type="submit">Filtrer</button>
    <a class="btn btn-ghost" href="index.php?action=events">Réinitialiser</a>
  </form>
  <p class="hint"><?= (int) $total ?> résultat(s)</p>
  <?php if (!$events): ?><div class="panel center">Aucun événement ne correspond.</div><?php endif; ?>
  <div class="grid-3"><?php foreach ($events as $e): require __DIR__ . '/_event_card.php'; endforeach; ?></div>
  <?php if ($pages > 1): ?><div class="pager">
    <?php if ($f['page'] > 1): ?><a href="<?= qs(['page' => $f['page'] - 1]) ?>">← Précédent</a><?php endif; ?>
    <span>Page <?= (int) $f['page'] ?> / <?= (int) $pages ?></span>
    <?php if ($f['page'] < $pages): ?><a href="<?= qs(['page' => $f['page'] + 1]) ?>">Suivant →</a><?php endif; ?>
  </div><?php endif; ?>
</main>
<?php require_once FRONT_INC . 'footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
</body>
</html>
