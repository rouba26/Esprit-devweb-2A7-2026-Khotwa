<?php $pageTitle = 'Ma capsule du futur'; $currentPage = 'community'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once FRONT_INC . 'head.php'; ?><link rel="stylesheet" href="css/support.css"></head>
<body id="top" class="">
<?php require_once FRONT_INC . 'spinner.php'; require_once FRONT_INC . 'navbar.php'; ?>
<main class="page narrow-lg">
  <?php render_flashes(); ?>
  <p><a href="index.php?action=support_groups">← Communauté</a></p>
  <div class="panel">
    <h1>Ma capsule du futur</h1>
    <p>Écris une lettre à ton futur toi. Elle reste cachée jusqu'à la date que tu choisis. <b>Personne d'autre ne peut la lire</b>, pas même l'équipe.</p>
    <?php render_errors($errors ?? []); ?>
    <form method="post" action="index.php?action=support_capsules" data-sp-validate>
      <?= csrf_field() ?>
      <label for="lettre">Ta lettre <small>(5 à 2000 caractères)</small></label>
      <textarea id="lettre" name="lettre" rows="6" maxlength="2000" data-count><?= e($_POST['lettre'] ?? '') ?></textarea>
      <label for="date_cible">Réouverture le</label>
      <input type="date" id="date_cible" name="date_cible" min="<?= e($minDate) ?>" value="<?= e($_POST['date_cible'] ?? '') ?>">
      <button class="btn btn-primary btn-block" type="submit">Sceller ma capsule</button>
    </form>
  </div>

  <h2>Mes capsules</h2>
  <?php if (!$capsules): ?><div class="panel center">Aucune capsule pour le moment.</div><?php endif; ?>
  <?php foreach ($capsules as $c): ?>
    <article class="sp-post <?= $c->getContenu() === null ? 'sp-seal' : '' ?>">
      <header class="sp-meta">
        <?php if ($c->getContenu() === null): ?><span class="sp-badge sp-badge-anim">Scellée</span> s'ouvre le <?= e((string) $c->getDateCible()) ?>
        <?php else: ?><span class="sp-badge">Ouverte</span> écrite le <?= e(substr($c->getCreatedAt(), 0, 10)) ?><?php endif; ?>
      </header>
      <?php if ($c->getContenu() !== null): ?><div class="sp-body"><?= nl2br(e($c->getContenu())) ?></div><?php endif; ?>
      <div class="sp-actions">
        <form method="post" action="index.php?action=post_delete" class="inline-form" data-confirm="Supprimer définitivement cette capsule ?">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= $c->getId() ?>"><input type="hidden" name="back" value="capsules">
          <button class="btn btn-sm btn-danger" type="submit">Supprimer</button>
        </form>
      </div>
    </article>
  <?php endforeach; ?>
</main>
<?php require_once FRONT_INC . 'footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
<script src="js/support.js"></script>
</body>
</html>
