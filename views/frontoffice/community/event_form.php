<?php $editing = $event !== null; $pageTitle = $editing ? 'Modifier un événement' : 'Nouvel événement'; $currentPage = 'events'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="">
<?php require_once FRONT_INC . 'spinner.php'; require_once FRONT_INC . 'navbar.php'; ?>
<main class="page narrow-lg">
  <div class="panel">
    <h1><?= e($pageTitle) ?></h1>
    <?php render_errors($errors ?? []); ?>
    <form method="post" action="index.php?action=<?= $editing ? 'event_edit&amp;id=' . $event->getId() : 'event_create' ?>" data-m6 novalidate>
      <?= csrf_field() ?>
      <?php require __DIR__ . '/_event_fields.php'; ?>
      <button class="btn btn-primary btn-block" type="submit"><?= $editing ? 'Enregistrer' : "Créer l'événement" ?></button>
    </form>
    <p class="links"><a href="index.php?action=organized">← Annuler</a></p>
  </div>
</main>
<?php require_once FRONT_INC . 'footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
<script src="js/community.js"></script>
</body>
</html>
