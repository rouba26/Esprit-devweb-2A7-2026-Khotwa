<?php
// List of the accounts (back office)
$pageTitle = 'Utilisateurs';
$currentPage = 'users';

// links of the columns to sort the table (click again = other direction)
$sortColumns = [
    'id' => 'ID',
    'username' => 'Pseudo',
    'email' => 'E-mail',
    'role' => 'Rôle',
    'derniere_connexion' => 'Dernière connexion',
    'created_at' => 'Inscrit le',
];
$sortLinks = [];
foreach ($sortColumns as $col => $label) {
    $dir = 'asc';
    $arrow = '';
    if ($f['sort'] === $col) {
        if ($f['dir'] === 'ASC') {
            $dir = 'desc';
            $arrow = ' ▲';
        } else {
            $arrow = ' ▼';
        }
    }
    $sortLinks[$col] = '<a href="' . qs(['sort' => $col, 'dir' => $dir, 'page' => 1]) . '">' . e($label) . $arrow . '</a>';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head><?php include_once BACK_INC . 'head.php'; ?></head>
<body>
<?php include_once BACK_INC . 'sidebar.php'; ?>
<div class="card panel">
  <form class="filters" method="get" action="index.php">
    <input type="hidden" name="action" value="admin_users">
    <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Rechercher un pseudo ou un e-mail…">
    <select name="role"><option value="">Tous les rôles</option>
      <?php foreach (['user', 'professional', 'admin'] as $r): ?><option value="<?= $r ?>" <?php if ($f['role'] === $r) { echo 'selected'; } ?>><?= e(role_label($r)) ?></option><?php endforeach; ?></select>
    <select name="etat"><option value="">Tous les états</option>
      <option value="actif" <?php if ($f['etat'] === 'actif') { echo 'selected'; } ?>>Actifs</option>
      <option value="bloque" <?php if ($f['etat'] === 'bloque') { echo 'selected'; } ?>>Bloqués</option>
      <option value="attente" <?php if ($f['etat'] === 'attente') { echo 'selected'; } ?>>Pros en attente</option></select>
    <button class="btn btn-primary" type="submit">Filtrer</button>
    <a class="btn btn-ghost" href="index.php?action=admin_users">Réinitialiser</a>
    <span class="spacer"></span>
    <a class="btn btn-ghost" href="<?= qs(['action' => 'admin_export']) ?>">⬇ Export CSV</a>
    <a class="btn btn-primary" href="index.php?action=admin_user_create">+ Ajouter</a>
  </form>
  <p class="hint"><?= (int) $total ?> résultat(s)</p>
  <div class="table-wrap tbl-wrap"><table class="tbl">
    <thead><tr><th><?= $sortLinks['id'] ?></th><th><?= $sortLinks['username'] ?></th><th><?= $sortLinks['email'] ?></th>
      <th><?= $sortLinks['role'] ?></th><th>État</th><th><?= $sortLinks['derniere_connexion'] ?></th><th><?= $sortLinks['created_at'] ?></th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (!$users): ?><tr><td colspan="8" class="empty">Aucun utilisateur ne correspond.</td></tr><?php endif; ?>
    <?php foreach ($users as $u):
      // the line of the admin himself
      $self = $u->getId() === (int) $_SESSION['user_id'];
      $lastLogin = $u->getDerniereConnexion();
      if ($lastLogin === null) {
          $lastLogin = '—';
      } ?>
      <tr>
        <td><?= $u->getId() ?></td>
        <td><img class="avatar sm" src="<?= e(avatar_url($u->getPhoto())) ?>" alt=""> <?= e($u->getUsername()) ?><?php if ($self) { echo ' <small>(toi)</small>'; } ?></td>
        <td><?= e($u->getEmail()) ?></td>
        <td>
          <?php if ($self): ?><span class="badge badge-admin">Administrateur</span><?php else: ?>
          <form method="post" action="index.php?action=admin_user_role" class="inline">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $u->getId() ?>">
            <select name="role" data-autosubmit><?php foreach (['user', 'professional', 'admin'] as $r): ?>
              <option value="<?= $r ?>" <?php if ($u->getRole() === $r) { echo 'selected'; } ?>><?= e(role_label($r)) ?></option><?php endforeach; ?></select>
          </form><?php endif; ?>
        </td>
        <td><?php if (!$u->getActif()): ?><span class="badge badge-off">Bloqué</span>
            <?php elseif ($u->isPro() && !$u->getValide()): ?><span class="badge badge-wait">En attente</span>
            <?php else: ?><span class="badge badge-on">Actif</span><?php endif; ?></td>
        <td><?= e($lastLogin) ?></td>
        <td><?= e(substr($u->getCreatedAt(), 0, 10)) ?></td>
        <td class="actions">
          <a class="btn btn-sm" href="index.php?action=admin_user_edit&amp;id=<?= $u->getId() ?>">Modifier</a>
          <?php if (!$self): ?>
          <form method="post" action="index.php?action=admin_user_toggle" class="inline">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $u->getId() ?>">
            <input type="hidden" name="q" value="<?= e($f['q']) ?>"><input type="hidden" name="role_f" value="<?= e($f['role']) ?>">
            <input type="hidden" name="etat" value="<?= e($f['etat']) ?>"><input type="hidden" name="page" value="<?= (int) $f['page'] ?>">
            <button class="btn btn-sm" type="submit"><?php if ($u->getActif()) { echo 'Bloquer'; } else { echo 'Débloquer'; } ?></button>
          </form>
          <form method="post" action="index.php?action=admin_user_delete" class="inline" data-confirm="Supprimer définitivement <?= e($u->getUsername()) ?> ?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $u->getId() ?>">
            <button class="btn btn-sm btn-danger" type="submit">Supprimer</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php if ($pages > 1): ?>
  <div class="pager">
    <?php if ($f['page'] > 1): ?><a href="<?= qs(['page' => $f['page'] - 1]) ?>">← Précédent</a><?php endif; ?>
    <span>Page <?= (int) $f['page'] ?> / <?= (int) $pages ?></span>
    <?php if ($f['page'] < $pages): ?><a href="<?= qs(['page' => $f['page'] + 1]) ?>">Suivant →</a><?php endif; ?>
  </div>
  <?php endif; ?>
</div>
<?php include_once BACK_INC . 'footer.php'; include_once BACK_INC . 'scripts.php'; ?>
</body>
</html>
