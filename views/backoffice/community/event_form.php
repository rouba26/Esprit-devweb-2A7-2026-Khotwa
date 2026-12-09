<?php $editing = $event !== null; $pageTitle = $editing ? 'Modifier un événement' : 'Ajouter un événement'; $currentPage = 'events'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once BACK_INC . 'head.php'; ?></head>
<body>
<?php require_once BACK_INC . 'sidebar.php'; ?>
<div class="card panel form-card">
  <?php render_errors($errors ?? []); ?>
  <form method="post" action="index.php?action=<?= $editing ? 'admin_event_edit&amp;id=' . $event->getId() : 'admin_event_create' ?>" data-m6 novalidate>
    <?= csrf_field() ?>
    <?php require __DIR__ . '/../../frontoffice/community/_event_fields.php'; ?>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= $editing ? 'Enregistrer' : 'Créer' ?></button>
      <a class="btn btn-ghost" href="index.php?action=admin_events">Annuler</a>
    </div>
  </form>
</div>
<?php require_once BACK_INC . 'footer.php'; require_once BACK_INC . 'scripts.php'; ?>
<script src="js/community.js"></script>
</body>
</html>
