<?php $pageTitle = $group->getNom(); $currentPage = 'community'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once FRONT_INC . 'head.php'; ?><link rel="stylesheet" href="css/support.css"></head>
<body id="top" class="">
<?php require_once FRONT_INC . 'spinner.php'; require_once FRONT_INC . 'navbar.php'; ?>
<?php
/* Bouton d'action admin (un petit formulaire POST + CSRF par décision). */
$adminForm = function (PostModel $p, string $decision, string $label, string $cls = '', string $confirm = '') use ($group): string {
    return '<form method="post" action="index.php?action=admin_post_decision" class="inline-form"'
        . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '>'
        . csrf_field()
        . '<input type="hidden" name="id" value="' . $p->getId() . '"><input type="hidden" name="back" value="group">'
        . '<input type="hidden" name="group_id" value="' . $group->getId() . '">'
        . '<button class="btn btn-sm ' . e($cls) . '" name="decision" value="' . e($decision) . '" type="submit">' . e($label) . '</button></form>';
};
?>
<main class="page">
  <?php render_flashes(); ?>
  <p><a href="index.php?action=support_groups">← Tous les groupes</a></p>
  <div class="panel">
    <span class="sp-theme sp-theme-<?= e($group->getTheme()) ?>"><?= e($group->themeLabel()) ?></span>
    <h1><?= e($group->getNom()) ?></h1>
    <p><?= nl2br(e((string) $group->getDescription())) ?></p>
    <?php if ($group->getAnimateurNom()): ?><p class="hint">Animé par <b><?= e($group->getAnimateurNom()) ?></b> (professionnel validé)</p><?php endif; ?>
    <?php if ($group->getRegles()): ?>
      <details><summary><b>Règles du groupe</b></summary><p><?= nl2br(e($group->getRegles())) ?></p></details>
    <?php endif; ?>
    <p class="hint">Ce groupe ne remplace pas un avis médical. En cas d'urgence : 190.</p>
    <?php if (!$group->isActive()): ?><p class="alert alert-warning">Ce groupe est archivé : tu peux lire les messages, mais plus en écrire.</p><?php endif; ?>
    <?php if ($isAdmin): ?><p><a class="btn btn-sm" href="index.php?action=admin_support_moderation">File de modération</a></p><?php endif; ?>
  </div>

  <?php if ($group->isActive()): ?>
  <div class="panel">
    <h2>Écrire un message</h2>
    <form method="post" action="index.php?action=post_create" data-sp-validate>
      <?= csrf_field() ?><input type="hidden" name="group_id" value="<?= $group->getId() ?>">
      <label for="contenu">Ton message <small>(5 à 1000 caractères, sans HTML)</small></label>
      <textarea id="contenu" name="contenu" rows="4" maxlength="1000" data-count><?= e($old['contenu'] ?? '') ?></textarea>
      <label class="check"><input type="checkbox" name="anonyme" value="1" <?= !empty($old['anonyme']) ? 'checked' : '' ?>> Publier anonymement</label>
      <button class="btn btn-primary" type="submit">Publier</button>
    </form>
  </div>
  <?php endif; ?>

  <?php if (!$posts): ?><div class="panel center">Aucun message pour le moment. Sois la première personne à écrire.</div><?php endif; ?>
  <?php foreach ($posts as $top):
      $p = $top; $isReply = false; require __DIR__ . '/_post.php'; ?>
    <?php if (!empty($replies[$top->getId()])): ?>
      <div class="sp-replies">
        <?php foreach ($replies[$top->getId()] as $p): $isReply = true; require __DIR__ . '/_post.php'; endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endforeach; ?>

  <?php if ($pages > 1): ?>
  <div class="sp-pager">
    <?php if ($page > 1): ?><a href="<?= qs(['page' => $page - 1]) ?>">← Plus récents</a><?php endif; ?>
    <span>Page <?= (int) $page ?> / <?= (int) $pages ?></span>
    <?php if ($page < $pages): ?><a href="<?= qs(['page' => $page + 1]) ?>">Plus anciens →</a><?php endif; ?>
  </div>
  <?php endif; ?>
</main>
<?php require_once FRONT_INC . 'footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
<script src="js/support.js"></script>
</body>
</html>
