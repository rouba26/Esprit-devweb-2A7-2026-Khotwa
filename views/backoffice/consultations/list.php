<?php /* Attend : $consultations */
ad_open('Reports', 'Written after a completed appointment. Medical content: open a report only when it needs a correction.', [['Add a report', ad_url('admin_consultation_new'), 'go']]);
$rows = ad_search($consultations, ad_get('q'), static fn($c) => $c['patient_name'] . ' ' . $c['professional_name']); [$list, $page, $pages, $total] = ad_slice($rows); ?>
<section class="box">
  <?php ad_filter('admin_consultations', ['q' => ['Member or professional', null]], $total, 'report', 'reports'); ?>
  <?php if (!$list): ad_empty($consultations ? 'No report matches' : 'No report yet', $consultations ? '' : 'Professionals write them after a completed appointment.'); else: ?>
  <div class="tw"><table><thead><tr><th>Member</th><th>Professional</th><th>Appointment</th><th>Report dated</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($list as $c): $about = $c['patient_name'] . ' with ' . $c['professional_name']; ?><tr><td><strong><?= e($c['patient_name']) ?></strong></td><td><?= e($c['professional_name']) ?></td><td class="nw"><?= ad_day($c['date_rdv'] . ' ' . $c['heure'], true) ?></td><td class="nw"><?= ad_day($c['date_consultation'], true) ?></td>
    <td class="acts"><?= ad_edit('admin_consultation_edit', ['id' => $c['id']], $about) ?><?= ad_do('admin_consultation_delete', (int) $c['id'], 'Delete', ['about' => $about, 'danger' => true, 'confirm' => 'Delete the report of ' . $about . '? The assigned professional will no longer see it.']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php ad_pager($page, $pages); endif; ?>
</section>
<?php ad_close(); ?>
