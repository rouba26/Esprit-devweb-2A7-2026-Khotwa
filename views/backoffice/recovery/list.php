<?php /* Goals of the first version of the module. Attend : $items, $stats, $reflections */
ad_open('Earlier goals', 'Goals written before My world replaced the numbers. Members can no longer add any; you can sort or remove what remains. Entries and moods stay private.', [['Goal models', ad_url('m3_admin_templates')], ['Export totals as CSV', ad_url('m3_admin_export')]]);
$cat = ad_get('cat', array_keys(GOAL_CATEGORIES)); $st = ad_get('st', array_keys(GOAL_STATUSES)); $rows = array_values(array_filter($items, static fn($r) => ($cat === '' || $r['categorie'] === $cat) && ($st === '' || $r['statut'] === $st)));
$rows = ad_search($rows, ad_get('q'), static fn($r) => $r['titre']); [$list, $page, $pages, $total] = ad_slice($rows); $tone = ['en_cours' => 'info', 'en_pause' => 'wait', 'atteint' => 'ok', 'abandonne' => 'off'];
ad_nums([['Goals', (int) $stats['total']], ['Achieved', ad_num($stats['success_rate']) . '%'], ['Past their date', (int) $stats['late']], ['Private reflections', (int) $reflections['total'], '', 'counted, never read']]); ?>
<section class="box">
  <?php ad_filter('m3_admin_list', ['q' => ['Words in the goal', null], 'cat' => ['All topics', GOAL_CATEGORIES], 'st' => ['All states', GOAL_STATUSES]], $total, 'goal', 'goals'); ?>
  <?php if (!$list): ad_empty('No goal matches'); else: ?>
  <div class="tw"><table><thead><tr><th>Goal</th><th>Topic</th><th>State</th><th>Entries</th><th>Created</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($list as $r): $id = (int) $r['id']; ?><tr><td><strong><?= e($r['titre']) ?></strong></td>
    <td><form method="post" action="<?= ad_url('m3_admin_category') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><label class="sr" for="c<?= $id ?>">Topic of <?= e($r['titre']) ?></label><select id="c<?= $id ?>" name="categorie" data-ask="Move this goal to “%s”?"><?= ad_options(GOAL_CATEGORIES, $r['categorie']) ?></select></form></td>
    <td><?= ad_tag(goal_status_label($r['statut']), $tone[$r['statut']] ?? 'info') ?></td><td class="num"><?= (int) $r['entries'] ?></td><td class="nw"><?= ad_day($r['created_at']) ?></td>
    <td class="acts"><?= ad_do('m3_admin_delete', $id, 'Delete', ['about' => $r['titre'], 'danger' => true, 'confirm' => 'Delete this goal and its entries? The member loses them.']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php ad_pager($page, $pages); endif; ?>
</section>
<?php ad_close(); ?>
