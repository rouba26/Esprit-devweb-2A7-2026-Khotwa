<?php /* Attend : $rows */
ad_open('Assessments', 'Health information. Open one only when you need it to help the person or to remove it at their request.'); [$list, $page, $pages, $total] = ad_slice($rows); $tone = ['faible' => 'ok', 'modere' => 'wait', 'eleve' => 'off']; ?>
<section class="box">
  <?php ad_filter('admin_so_assessments', ['q' => ['Username or email', null], 'categorie' => ['All kinds', SO_MODES], 'niveau' => ['All levels', SO_NIVEAUX]], $total, 'assessment', 'assessments'); ?>
  <?php if (!$list): ad_empty('No assessment matches'); else: ?>
  <div class="tw"><table><thead><tr><th>Member</th><th>Date</th><th>Kind</th><th>Score</th><th>Level</th><th>Answers</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($list as $r): $about = $r['username'] . ', ' . strip_tags(ad_day($r['created_at'])); ?><tr><td><strong><?= e($r['username']) ?></strong><small><?= e($r['email']) ?></small></td><td class="nw"><?= ad_day($r['created_at'], true) ?></td><td><?= so_cat($r['categorie']) ?></td><td class="num"><?= so_pct($r['pourcentage']) ?><?php if ($r['alerte']): ?><small>signal raised</small><?php endif; ?></td>
    <td><?= ad_tag(SO_NIVEAUX[$r['niveau']] ?? $r['niveau'], $tone[$r['niveau']] ?? 'info') ?></td><td class="num"><?= (int) $r['nb_reponses'] ?></td>
    <td class="acts"><?= ad_edit('admin_so_assessment', ['id' => $r['id']], $about, 'Open') ?><?= ad_do('admin_so_assessment_delete', (int) $r['id'], 'Delete', ['about' => $about, 'danger' => true, 'confirm' => 'Delete this assessment of ' . $r['username'] . ' and all its answers? This cannot be undone.']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php ad_pager($page, $pages); endif; ?>
</section>
<?php ad_close(); ?>
