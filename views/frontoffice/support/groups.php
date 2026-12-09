<?php $pageTitle = 'Communauté'; $currentPage = 'community'; $logged = !empty($_SESSION['user_id']); ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once FRONT_INC . 'head.php'; ?><link rel="stylesheet" href="css/support.css"></head>
<body id="top" class="">
<?php require_once FRONT_INC . 'spinner.php'; require_once FRONT_INC . 'navbar.php'; ?>
<main class="page">
  <?php render_flashes(); ?>
  <div class="panel">
    <h1>Communauté</h1>
    <p class="lead">Des groupes de parole modérés, pour parler, écouter et se sentir moins seul(e). Tu peux écrire sous ton pseudo ou de façon anonyme.</p>
    <p class="alert alert-warning">Ces espaces ne remplacent pas un avis médical. En cas d'urgence, appelle le 190.</p>
    <?php if ($logged): ?>
      <div class="sp-links">
        <a class="btn" href="index.php?action=support_mine">Mes publications</a>
        <a class="btn" href="index.php?action=support_capsules">Ma capsule du futur</a>
        <a class="btn" href="index.php?action=support_futur">Mon futur moi</a>
      </div>
    <?php else: ?>
      <p class="hint">Les messages sont visibles uniquement par les membres connectés. <a href="index.php?action=login">Connexion</a> · <a href="index.php?action=register">Créer un compte</a></p>
    <?php endif; ?>
  </div>

  <?php if (!$groups): ?><div class="panel center">Aucun groupe pour le moment.</div><?php endif; ?>
  <div class="sp-grid">
    <?php foreach ($groups as $g): ?>
      <article class="sp-card">
        <span class="sp-theme sp-theme-<?= e($g->getTheme()) ?>"><?= e($g->themeLabel()) ?></span>
        <h3><?= e($g->getNom()) ?></h3>
        <p><?= e(mb_strimwidth((string) $g->getDescription(), 0, 160, '…')) ?></p>
        <?php if ($g->getAnimateurId() !== null): ?><p class="hint">Encadré par un professionnel</p><?php endif; ?>
        <?php if (!$g->isActive()): ?><p class="hint">Archivé : lecture seule</p><?php endif; ?>
        <?php if ($logged): ?>
          <a class="btn btn-primary" href="index.php?action=support_group&amp;id=<?= $g->getId() ?>">Entrer</a>
        <?php else: ?>
          <a class="btn btn-primary" href="index.php?action=register">Rejoindre</a>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>

  <div class="panel">
    <h2>Tu t'inquiètes pour un proche ?</h2>
    <p>Tu n'as pas besoin d'être concerné(e) directement : le groupe « Famille et proches » est fait pour toi. Pour comprendre comment en parler, lis aussi nos <a href="index.php?action=info&amp;page=prevention">guides de prévention</a>.</p>
  </div>
</main>
<?php require_once FRONT_INC . 'footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
<script src="js/support.js"></script>
</body>
</html>
