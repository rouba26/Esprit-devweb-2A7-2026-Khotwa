<?php /* Attend : $consultation (null for a new one), $eligibleAppointments (completed) */
$c = $consultation; ad_open($c ? 'Edit a report' : 'Add a report', 'A report belongs to a completed appointment. Only the assigned professional and authorized administrators can read it.', [], ['Reports', ad_url('admin_consultations')]);
$area = ['symptomes' => 'What the member described', 'diagnostic' => 'Assessment', 'traitement' => 'Support plan and advice']; ?>
<div class="box fm">
  <?php if (!$eligibleAppointments): ad_empty('No completed appointment without a report', 'A report can be written once an appointment has taken place.', ad_url('admin_appointments'), 'See the appointments'); else: ?>
  <form method="post" data-keep data-m2-report novalidate action="<?= ad_url('admin_consultation_save') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($c['id'] ?? 0) ?>">
    <div><label for="appointment_id">Completed appointment</label><select id="appointment_id" name="appointment_id" required><option value="">Choose</option><?php foreach ($eligibleAppointments as $a): ?><option data-start="<?= e($a['date_rdv'].'T'.substr($a['heure'],0,5)) ?>" value="<?= (int) $a['id'] ?>"<?= (int) ($c['appointment_id'] ?? 0) === (int) $a['id'] ? ' selected' : '' ?>><?= e($a['patient_name']) ?> with <?= e($a['professional_name']) ?>, <?= ad_day($a['date_rdv'] . ' ' . $a['heure'], true) ?></option><?php endforeach; ?></select></div>
    <div><label for="motif">Reason for the visit</label><input id="motif" name="motif" maxlength="255" required value="<?= e((string) ($c['motif'] ?? '')) ?>"></div>
    <?php foreach ($area as $k => $l): ?><div><label for="<?= $k ?>"><?= $l ?></label><textarea id="<?= $k ?>" name="<?= $k ?>" rows="4" maxlength="10000" required><?= e((string) ($c[$k] ?? '')) ?></textarea></div><?php endforeach; ?>
    <div><label for="date_consultation">Date and time</label><input id="date_consultation" type="datetime-local" name="date_consultation" max="<?= date('Y-m-d\TH:i') ?>" required value="<?= date('Y-m-d\TH:i', !empty($c['date_consultation']) ? strtotime($c['date_consultation']) : time()) ?>"></div>
    <div class="fm-end"><button class="btn btn-go" type="submit"><?= $c ? 'Save' : 'Add the report' ?></button><a class="btn" href="<?= ad_url('admin_consultations') ?>">Cancel</a></div>
  </form><?php endif; ?></div>
<?php ad_close(['js/m2-report-validation.js']); ?>
