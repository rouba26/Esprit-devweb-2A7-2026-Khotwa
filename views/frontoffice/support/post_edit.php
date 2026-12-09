<?php $pageTitle = 'Modifier mon message'; $currentPage = 'community'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once FRONT_INC . 'head.php'; ?><link rel="stylesheet" href="css/support.css"></head>
<body id="top" class="">
<?php require_once FRONT_INC . 'spinner.php'; require_once FRONT_INC . 'navbar.php'; ?>
<main class="page narrow-lg">
  <div class="panel">
    <h1>Modifier mon message</h1>
    <p class="hint">Groupe : <?= e($group->getNom()) ?></p>
    <?php render_errors($errors ?? []); ?>
    <form method="post" action="index.php?action=post_edit&amp;id=<?= $post->getId() ?>" data-sp-validate>
      <?= csrf_field() ?>
      <label for="contenu">Ton message <small>(5 à 1000 caractères, sans HTML)</small></label>
      <textarea id="contenu" name="contenu" rows="5" maxlength="1000" data-count><?= e($_POST['contenu'] ?? (string) $post->getContenu()) ?></textarea>
      <?php $anon = $_POST ? !empty($_POST['anonyme']) : (bool) $post->getAnonyme(); ?>
      <label class="check"><input type="checkbox" name="anonyme" value="1" <?= $anon ? 'checked' : '' ?>> Publier anonymement</label>
      <button class="btn btn-primary" type="submit">Enregistrer</button>
      <a class="btn btn-ghost" href="index.php?action=support_group&amp;id=<?= $group->getId() ?>">Annuler</a>
    </form>
  </div>
</main>
<?php require_once FRONT_INC . 'footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
<script src="js/support.js"></script>
</body>
</html>
