<?php /* Attend : $rows, $levels, $k */
ad_open('Suggestions', 'The next step offered with a result. The one that fits the answers best is shown.', [['Add a suggestion', ad_url('admin_so_advice_form'), 'go']]); [$list, $page, $pages, $total] = ad_slice($rows); ?>
<section class="box">
  <?php ad_filter('admin_so_advice', ['q' => ['Words in the suggestion', null], 'type' => ['All kinds', SO_RECO_TYPES], 'state' => ['All states', ['on' => 'In use', 'off' => 'Off']]], $total, 'suggestion', 'suggestions'); ?>
  <?php if (!$list): ad_empty('No suggestion matches'); else: ?>
  <div class="tw"><table><thead><tr><th>Suggestion</th><th>Kind</th><th>For</th><th>Priority</th><th>Shown</th><th>Found useful</th><th>State</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($list as $r): ?><tr><td><strong><?= e($r['titre']) ?></strong><small><?= e($r['description']) ?></small></td><td><?= e(SO_RECO_TYPES[$r['type']] ?? $r['type']) ?></td><td><?= e($levels[$r['niveau_min']]) ?><?php if ($r['categorie']): ?><small><?= so_cat($r['categorie']) ?></small><?php endif; ?></td><td class="num"><?= (int) $r['priorite'] ?></td><td class="num"><?= (int) $r['shown'] ?></td>
    <td class="nw"><?= (int) $r['voters'] >= $k ? round($r['useful'] / $r['voters'] * 100) . '%' : '<span class="none">too few votes</span>' ?></td><td><?= $r['actif'] ? ad_tag('In use', 'ok') : ad_tag('Off', 'off') ?></td>
    <td class="acts"><?= ad_edit('admin_so_advice_form', ['id' => $r['id']], $r['titre']) ?><?= ad_do('admin_so_advice_toggle', (int) $r['id'], $r['actif'] ? 'Turn off' : 'Turn on', ['about' => $r['titre']]) ?><?php if (!(int) $r['shown']): ?><?= ad_do('admin_so_advice_delete', (int) $r['id'], 'Delete', ['about' => $r['titre'], 'danger' => true, 'confirm' => 'Delete “' . $r['titre'] . '”? This cannot be undone.']) ?><?php endif; ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php ad_pager($page, $pages); endif; ?>
</section>
<p class="hint">A suggestion already shown to someone can be turned off, not deleted: it is part of their result.</p>
<?php ad_close(); ?>
