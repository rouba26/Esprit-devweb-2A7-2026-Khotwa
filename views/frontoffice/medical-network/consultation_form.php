<?php
$pageTitle = $consultation ? 'Edit a report' : 'New report';
$proTab = 'consultations';
$val = static fn($key, $default = '') => e((string) ($consultation[$key] ?? $default));
require __DIR__ . '/_pro_top.php';
?>
  <div class="mn-book-layout pp-form-layout">
    <aside class="mn-book-who">
      <h2><?= $consultation ? 'Edit the report' : 'A new report' ?></h2>
      <p class="mn-book-spec">For a completed appointment</p>
      <ol class="mn-book-steps">
        <li>Choose the completed appointment</li>
        <li>Note the reason and symptoms</li>
        <li>Write your diagnosis and the treatment</li>
      </ol>
      <p class="pp-who-note">Only you and the KHOTWA team can read the report.</p>
    </aside>

    <form class="mn-book-form" method="post" action="index.php?action=consultation_save" data-m2-report novalidate>
      <h1><?= $consultation ? 'Edit the report' : 'New consultation report' ?></h1>
      <p class="mn-lead">Fields marked * are required.</p>
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($consultation['id'] ?? 0) ?>">

      <div class="mn-field">
        <label for="cf-rdv">Completed appointment *</label>
        <?php if (!$eligibleAppointments): ?>
          <p class="pp-note">No completed appointment without a report. Mark an appointment as completed in <a class="pf-link" href="index.php?action=professional_appointments">Requests</a> first.</p>
        <?php endif; ?>
        <select id="cf-rdv" name="appointment_id" required>
          <option value="">Select an appointment</option>
          <?php foreach ($eligibleAppointments as $a): ?>
            <option data-start="<?= e($a['date_rdv'].'T'.substr($a['heure'],0,5)) ?>" value="<?= (int) $a['id'] ?>" <?= (int) ($consultation['appointment_id'] ?? 0) === (int) $a['id'] ? 'selected' : '' ?>><?= e($a['patient_name']) ?> · <?= e(date('j M Y', strtotime($a['date_rdv']))) ?> at <?= e(substr($a['heure'], 0, 5)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($eligibleAppointments): require __DIR__ . '/voice_panel.php'; endif; ?>
      <div class="mn-field"><label for="cf-motif">Reason *</label><input id="cf-motif" name="motif" maxlength="255" required value="<?= $val('motif') ?>"></div>
      <div class="mn-field"><label for="cf-sym">Symptoms *</label><textarea id="cf-sym" name="symptomes" rows="3" maxlength="10000" required><?= $val('symptomes') ?></textarea></div>
      <div class="mn-field"><label for="cf-diag">Diagnosis *</label><textarea id="cf-diag" name="diagnostic" rows="3" maxlength="10000" required><?= $val('diagnostic') ?></textarea></div>
      <div class="mn-field"><label for="cf-trt">Treatment and recommendations *</label><textarea id="cf-trt" name="traitement" rows="3" maxlength="10000" required><?= $val('traitement') ?></textarea></div>
      <div class="mn-field"><label for="cf-date">Consultation date and time *</label><input id="cf-date" type="datetime-local" name="date_consultation" max="<?= date('Y-m-d\TH:i') ?>" required value="<?= e(!empty($consultation['date_consultation']) ? date('Y-m-d\TH:i', strtotime($consultation['date_consultation'])) : date('Y-m-d\TH:i')) ?>"></div>
      <div class="mn-form-actions">
        <button class="btn btn-primary" type="submit"<?= !$eligibleAppointments ? ' disabled' : '' ?>>Save the report</button>
        <a class="pf-link" href="index.php?action=my_consultations">Cancel</a>
      </div>
    </form>
  </div>
<script defer src="<?= so_asset('js/m2-report-validation.js') ?>"></script>
<?php if ($eligibleAppointments): ?><script defer src="<?= so_asset('js/voice-consultation.js') ?>"></script><?php endif; ?>
<?php require __DIR__ . '/_pro_bottom.php'; ?>
