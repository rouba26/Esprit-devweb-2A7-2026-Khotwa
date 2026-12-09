<?php $pageTitle = 'Groupes de soutien'; $currentPage = 'support_groups'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once BACK_INC . 'head.php'; ?><link rel="stylesheet" href="css/support.css"></head>
<body>
<?php require_once BACK_INC . 'sidebar.php'; ?>
<div class="card panel">
  <form class="filters" method="get" action="index.php">
    <input type="hidden" name="action" value="admin_support_groups">
    <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Rechercher un groupe…">
    <select name="theme"><option value="">Tous les thèmes</option>
      <?php foreach (SupportGroupModel::THEMES as $k => $l): ?><option value="<?= e($k) ?>" <?= $f['theme'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <select name="statut"><option value="">Tous les statuts</option>
      <option value="actif" <?= $f['statut'] === 'actif' ? 'selected' : '' ?>>Actifs</option>
      <option value="archive" <?= $f['statut'] === 'archive' ? 'selected' : '' ?>>Archivés</option></select>
    <button class="btn btn-primary" type="submit">Filtrer</button>
    <a class="btn btn-ghost" href="index.php?action=admin_support_groups">Réinitialiser</a>
    <span class="spacer"></span>
    <a class="btn btn-primary" href="index.php?action=admin_support_group_create">+ Nouveau groupe</a>
  </form>
  <p class="hint"><?= count($groups) ?> groupe(s)</p>
  <div class="table-wrap tbl-wrap"><table class="tbl">
    <thead><tr><th>ID</th><th>Nom</th><th>Thème</th><th>Statut</th><th>Animateur</th><th>Messages</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (!$groups): ?><tr><td colspan="7" class="empty">Aucun groupe.</td></tr><?php endif; ?>
    <?php foreach ($groups as $g): ?>
      <tr>
        <td><?= $g->getId() ?></td>
        <td><?= e($g->getNom()) ?></td>
        <td><span class="sp-theme sp-theme-<?= e($g->getTheme()) ?>"><?= e($g->themeLabel()) ?></span></td>
        <td><?= $g->isActive() ? '<span class="badge badge-on">Actif</span>' : '<span class="badge badge-off">Archivé</span>' ?></td>
        <td><?= e($g->getAnimateurNom() ?? '—') ?></td>
        <td><?= $g->getNbPosts() ?></td>
        <td class="actions">
          <a class="btn btn-sm" href="index.php?action=admin_support_group_edit&amp;id=<?= $g->getId() ?>">Modifier</a>
          <form method="post" action="index.php?action=admin_support_group_toggle" class="inline">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $g->getId() ?>">
            <button class="btn btn-sm" type="submit"><?= $g->isActive() ? 'Archiver' : 'Réactiver' ?></button>
          </form>
          <form method="post" action="index.php?action=admin_support_group_delete" class="inline" data-confirm="Supprimer le groupe « <?= e($g->getNom()) ?> » et tous ses messages ?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $g->getId() ?>">
            <button class="btn btn-sm btn-danger" type="submit">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>
<?php require_once BACK_INC . 'footer.php'; require_once BACK_INC . 'scripts.php'; ?>
</body>
</html>
