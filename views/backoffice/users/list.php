<?php /* Attend : $users (UserModel[]), $total, $pages, $f */
ad_open('Accounts', 'Members, professionals and administrators: who can log in, and with which role.', [['Export as CSV', qs(['action' => 'admin_export'])], ['Add an account', ad_url('admin_user_create'), 'go']]);
$roles = ['user' => 'Member', 'professional' => 'Professional', 'admin' => 'Administrator'];
$sort = static function (string $col, string $label) use ($f): string {
    $on = $f['sort'] === $col; $up = $on && $f['dir'] === 'ASC';
    return '<a href="' . qs(['sort' => $col, 'dir' => $up ? 'desc' : 'asc', 'page' => 1]) . '"' . ($on ? ' aria-sort="' . ($up ? 'ascending' : 'descending') . '"' : '') . '>' . e($label) . ($on ? ($up ? ' ▲' : ' ▼') : '') . '</a>';
}; ?>
<section class="box">
  <?php ad_filter('admin_users', ['q' => ['Username or email', null], 'role' => ['All roles', $roles], 'etat' => ['All states', ['actif' => 'Active', 'bloque' => 'Blocked', 'attente' => 'Waiting for approval']]], (int) $total, 'account', 'accounts'); ?>
  <?php if (!$users): ad_empty('No account matches', 'Try another word, or clear the filters.'); else: ?>
  <div class="tw"><table><thead><tr><th><?= $sort('username', 'Username') ?></th><th><?= $sort('email', 'Email') ?></th><th>Role</th><th>State</th><th><?= $sort('derniere_connexion', 'Last login') ?></th><th><?= $sort('created_at', 'Joined') ?></th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($users as $u): $id = $u->getId(); $self = $id === (int) $_SESSION['user_id']; $name = $u->getUsername(); ?>
    <tr>
      <td><span class="person"><img src="<?= e(avatar_url($u->getPhoto())) ?>" alt=""><span><strong><?= e($name) ?></strong><?php if ($self): ?><small>you</small><?php endif; ?></span></span></td>
      <td><?= e($u->getEmail()) ?></td>
      <td><?php if ($self): ?>Administrator<?php else: ?><form method="post" action="<?= ad_url('admin_user_role') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><label class="sr" for="r<?= $id ?>">Role of <?= e($name) ?></label><select id="r<?= $id ?>" name="role" data-ask="Give <?= e($name) ?> the role “%s”?"><?= ad_options($roles, $u->getRole()) ?></select></form><?php endif; ?></td>
      <td><?= !$u->getActif() ? ad_tag('Blocked', 'off') : ($u->isPro() && !$u->getValide() ? ad_tag('Waiting', 'wait') : ad_tag('Active', 'ok')) ?></td>
      <td class="nw"><?= $u->getDerniereConnexion() ? ad_day($u->getDerniereConnexion()) : '<span class="none">never</span>' ?></td>
      <td class="nw"><?= ad_day($u->getCreatedAt()) ?></td>
      <td class="acts"><?= ad_edit('admin_user_edit', ['id' => $id], $name) ?><?php if (!$self): ?>
        <?= ad_do('admin_user_toggle', $id, $u->getActif() ? 'Block' : 'Unblock', ['about' => $name, 'fields' => ['q' => $f['q'], 'role_f' => $f['role'], 'etat' => $f['etat'], 'page' => $f['page']]] + ($u->getActif() ? ['confirm' => $name . ' will not be able to log in. You can unblock the account later.'] : [])) ?>
        <?= ad_do('admin_user_delete', $id, 'Delete', ['about' => $name, 'danger' => true, 'confirm' => 'Delete the account of ' . $name . ' and everything linked to it? This cannot be undone.']) ?><?php endif; ?></td>
    </tr>
  <?php endforeach; ?></tbody></table></div><?php ad_pager((int) $f['page'], (int) $pages); endif; ?>
</section>
<?php ad_close(); ?>
