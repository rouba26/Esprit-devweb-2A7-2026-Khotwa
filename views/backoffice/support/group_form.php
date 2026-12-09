<?php $editing = $group !== null; $pageTitle = $editing ? 'Modifier un groupe' : 'Nouveau groupe'; $currentPage = 'support_groups'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once BACK_INC . 'head.php'; ?><link rel="stylesheet" href="css/support.css"></head>
<body>
<?php require_once BACK_INC . 'sidebar.php'; ?>
<?php
$v = fn(string $k, string $getter) => e($_POST[$k] ?? ($group ? ($group->$getter() ?? '') : ''));
$theme = $_POST['theme'] ?? ($group ? $group->getTheme() : 'general');
$statut = $_POST['statut'] ?? ($group ? $group->getStatut() : 'actif');
$anim = (int) ($_POST['animateur_id'] ?? ($group ? ($group->getAnimateurId() ?? 0) : 0));
?>
<div class="card panel form-card">
  <?php render_errors($errors ?? []); ?>
  <form method="post" action="index.php?action=<?= $editing ? 'admin_support_group_edit&amp;id=' . $group->getId() : 'admin_support_group_create' ?>" novalidate>
    <?= csrf_field() ?>
    <label for="nom">Nom du groupe</label>
    <input type="text" id="nom" name="nom" value="<?= $v('nom', 'getNom') ?>" maxlength="100">
    <label for="description">Description <small>(10 à 1000 caractères)</small></label>
    <textarea id="description" name="description" rows="4" maxlength="1000"><?= $v('description', 'getDescription') ?></textarea>
    <div class="row2">
      <div><label for="theme">Thème</label>
        <select id="theme" name="theme"><?php foreach (SupportGroupModel::THEMES as $k => $l): ?><option value="<?= e($k) ?>" <?= $theme === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div><label for="statut">Statut</label>
        <select id="statut" name="statut"><option value="actif" <?= $statut === 'actif' ? 'selected' : '' ?>>Actif</option><option value="archive" <?= $statut === 'archive' ? 'selected' : '' ?>>Archivé (lecture seule)</option></select></div>
    </div>
    <label for="animateur_id">Animateur <small>(facultatif : professionnel validé qui encadre le groupe)</small></label>
    <select id="animateur_id" name="animateur_id"><option value="0">Aucun</option>
      <?php foreach ($animateurs as $a): ?><option value="<?= (int) $a['id'] ?>" <?= $anim === (int) $a['id'] ? 'selected' : '' ?>><?= e($a['username']) ?> · <?= e((string) $a['specialite']) ?></option><?php endforeach; ?></select>
    <label for="regles">Règles du groupe <small>(facultatif)</small></label>
    <textarea id="regles" name="regles" rows="4" maxlength="1000"><?= $v('regles', 'getRegles') ?></textarea>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= $editing ? 'Enregistrer' : 'Créer le groupe' ?></button>
      <a class="btn btn-ghost" href="index.php?action=admin_support_groups">Annuler</a>
    </div>
  </form>
</div>
<?php require_once BACK_INC . 'footer.php'; require_once BACK_INC . 'scripts.php'; ?>
</body>
</html>
