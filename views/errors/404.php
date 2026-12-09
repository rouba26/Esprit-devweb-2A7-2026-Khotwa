<?php $pageTitle = 'Page introuvable'; $currentPage = ''; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php include_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="">
<?php include_once FRONT_INC . 'spinner.php'; include_once FRONT_INC . 'navbar.php'; ?>
<main class="page narrow"><div class="panel center">
  <h1>404 · Page introuvable</h1>
  <p>Cette page n'existe pas (ou pas encore).</p>
  <a class="btn btn-primary" href="index.php?action=home">Retour à l'accueil</a>
</div></main>
<?php include_once FRONT_INC . 'footer.php'; include_once FRONT_INC . 'scripts.php'; ?>
</body>
</html>
