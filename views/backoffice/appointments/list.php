<?php /* Attend : $appointments */
ad_open('Appointments', 'Professionals answer their own requests. You can cancel an appointment that is still ahead, and remove declined or cancelled ones.'); [$list, $page, $pages, $total] = ad_slice($appointments);
$states = ['en_attente', 'confirme', 'refuse', 'annule', 'termine']; $tone = ['en_attente' => 'wait', 'confirme' => 'ok', 'refuse' => 'off', 'annule' => 'off', 'termine' => 'info']; ?>
<section class="box">
  <?php ad_filter('admin_appointments', ['search' => ['Member or professional', null], 'statut' => ['All states', array_combine($states, array_map('rdv_status_label', $states))], 'mode' => ['Online and in person', ['presentiel' => 'In person', 'en_ligne' => 'Online']]], $total, 'appointment', 'appointments'); ?>
  <?php if (!$list): ad_empty('No appointment matches'); else: ?>
  <div class="tw"><table><thead><tr><th>Date</th><th>Member</th><th>Professional</th><th>Mode</th><th>State</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($list as $a): $when = $a['date_rdv'] . ' ' . $a['heure']; $about = $a['patient_name'] . ', ' . strip_tags(ad_day($when, true)); ?><tr><td class="nw"><strong><?= ad_day($when, true) ?></strong></td><td><?= e($a['patient_name']) ?></td><td><?= e($a['professional_name']) ?><small><?= e(speciality_label($a['specialite'])) ?></small></td><td><?= e(rdv_mode_label($a['mode'])) ?></td><td><?= ad_tag(rdv_status_label($a['statut']), $tone[$a['statut']] ?? 'info') ?></td>
    <td class="acts"><?php if (in_array($a['statut'], ['annule', 'refuse'], true)): ?><?= ad_do('admin_appointment_delete', (int) $a['id'], 'Delete', ['about' => $about, 'danger' => true, 'confirm' => 'Delete this appointment from the records? This cannot be undone.']) ?><?php elseif (in_array($a['statut'], ['en_attente', 'confirme'], true) && strtotime($when) > time()): ?><?= ad_do('admin_appointment_cancel', (int) $a['id'], 'Cancel', ['about' => $about, 'danger' => true, 'confirm' => 'Cancel the appointment of ' . $a['patient_name'] . ' with ' . $a['professional_name'] . '?']) ?><?php else: ?><span class="none">nothing to do</span><?php endif; ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php ad_pager($page, $pages); endif; ?>
</section>
<?php ad_close(); ?>
