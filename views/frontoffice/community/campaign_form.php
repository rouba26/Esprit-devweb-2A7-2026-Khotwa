<?php $editing = $campaign !== null; $pageTitle = $editing ? 'Modifier une campagne' : 'Nouvelle campagne'; $currentPage = 'campaigns'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="">
<?php require_once FRONT_INC . 'spinner.php'; require_once FRONT_INC . 'navbar.php'; ?>
<?php $v = fn(string $k, string $g) => e($_POST[$k] ?? ($campaign ? ($campaign->$g() ?? '') : '')); ?>
<main class="page narrow-lg">
  <div class="panel">
    <h1><?= e($pageTitle) ?></h1>
    <?php render_errors($errors ?? []); ?>
    <form method="post" enctype="multipart/form-data" action="index.php?action=<?= $editing ? 'campaign_edit&amp;id=' . $campaign->getId() : 'campaign_create' ?>" data-m6 novalidate>
      <?= csrf_field() ?>
      <label for="titre">Titre</label>
      <input type="text" id="titre" name="titre" value="<?= $v('titre', 'getTitre') ?>" maxlength="150">
      <label for="description">Description</label>
      <textarea id="description" name="description" rows="4" maxlength="2000"><?= $v('description', 'getDescription') ?></textarea>
      <div class="row2">
        <div><label for="date_debut">Date de début</label><input type="date" id="date_debut" name="date_debut" value="<?= $v('date_debut', 'getDateDebut') ?>"></div>
        <div><label for="date_fin">Date de fin</label><input type="date" id="date_fin" name="date_fin" value="<?= $v('date_fin', 'getDateFin') ?>"></div>
      </div>
      <label for="image">Image <small>(JPG, PNG, WEBP · 2 Mo max · optionnelle)</small></label>
      <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
      <?php if ($editing && $campaign->getImage()): ?>
        <img src="<?= e(upload_url($campaign->getImage())) ?>" alt="" style="max-height:90px;margin-top:8px;border-radius:8px">
        <label class="check"><input type="checkbox" name="remove_image" value="1"> Supprimer l'image</label>
      <?php endif; ?>
      <p class="hint">Le statut est calculé automatiquement selon les dates.</p>
      <button class="btn btn-primary btn-block" type="submit"><?= $editing ? 'Enregistrer' : 'Créer la campagne' ?></button>
    </form>
    <p class="links"><a href="index.php?action=manage_campaigns">← Annuler</a></p>
  </div>
</main>
<?php require_once FRONT_INC . 'footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
<script src="js/community.js"></script>
</body>
</html>
