<?php /* Attend : $groups (SupportGroupModel[]) */
ad_open('Circles', 'Places where members talk to each other. An archived circle can still be read, but nobody can write in it.', [['Add a circle', ad_url('admin_support_group_create'), 'go']]); [$list, $page, $pages, $total] = ad_slice($groups); ?>
<section class="box">
  <?php ad_filter('admin_support_groups', ['q' => ['Name of the circle', null], 'theme' => ['All themes', SupportGroupModel::THEMES], 'statut' => ['All states', ['actif' => 'Open', 'archive' => 'Archived']]], $total, 'circle', 'circles'); ?>
  <?php if (!$list): ad_empty('No circle matches'); else: ?>
  <div class="tw"><table><thead><tr><th>Circle</th><th>Theme</th><th>Led by</th><th>Messages</th><th>State</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($list as $g): $n = $g->getNom(); ?><tr><td><strong><?= e($n) ?></strong><small><?= e(mb_strimwidth((string) $g->getDescription(), 0, 110, '…')) ?></small></td><td><?= e($g->themeLabel()) ?></td><td><?= $g->getAnimateurNom() ? e($g->getAnimateurNom()) : '<span class="none">nobody</span>' ?></td><td class="num"><?= $g->getNbPosts() ?></td><td><?= $g->isActive() ? ad_tag('Open', 'ok') : ad_tag('Archived', 'off') ?></td>
    <td class="acts"><?= ad_edit('support_group', ['id' => $g->getId()], $n, 'Open') ?><?= ad_edit('admin_support_group_edit', ['id' => $g->getId()], $n) ?><?= ad_do('admin_support_group_toggle', $g->getId(), $g->isActive() ? 'Archive' : 'Reopen', ['about' => $n]) ?><?= ad_do('admin_support_group_delete', $g->getId(), 'Delete', ['about' => $n, 'danger' => true, 'confirm' => 'Delete “' . $n . '” and its ' . $g->getNbPosts() . ' messages? This cannot be undone. Archiving keeps them.']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php ad_pager($page, $pages); endif; ?>
</section>
<?php ad_close(); ?>
