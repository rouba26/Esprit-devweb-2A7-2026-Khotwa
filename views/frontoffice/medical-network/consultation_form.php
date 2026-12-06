<?php
$pageTitle=$consultation?'Modifier une consultation':'Nouvelle consultation'; $currentPage='consultations';
$val=static fn($key,$default='')=>e((string)($consultation[$key]??$default));
?>
<!DOCTYPE html><html lang="fr"><head><?php require_once FRONT_INC.'head.php'; ?></head><body>
<?php require_once FRONT_INC.'spinner.php'; require_once FRONT_INC.'navbar.php'; ?>
<main class="page narrow-lg"><?php render_flashes(); ?>
<section class="ux-hero"><small>ESPACE PROFESSIONNEL</small><h1><?= $consultation?'Modifier le compte rendu':'Nouvelle consultation' ?></h1><p>Le compte rendu est lié à un rendez-vous terminé.</p></section>
<form class="card panel" method="post" action="index.php?action=consultation_save" data-validate-form>
<?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($consultation['id']??0) ?>">
<label>Rendez-vous terminé *</label><select name="appointment_id" required><option value="">Sélectionner un rendez-vous</option>
<?php foreach($eligibleAppointments as $a): ?><option value="<?= (int)$a['id'] ?>" <?= (int)($consultation['appointment_id']??0)===(int)$a['id']?'selected':'' ?>>#<?= (int)$a['id'] ?> · <?= e($a['patient_name']) ?> · <?= e($a['date_rdv'].' '.$a['heure']) ?></option><?php endforeach; ?></select>
<label>Motif *</label><input name="motif" maxlength="255" required value="<?= $val('motif') ?>">
<label>Symptômes *</label><textarea name="symptomes" rows="3" maxlength="10000" required><?= $val('symptomes') ?></textarea>
<label>Diagnostic *</label><textarea name="diagnostic" rows="3" maxlength="10000" required><?= $val('diagnostic') ?></textarea>
<label>Traitement et recommandations *</label><textarea name="traitement" rows="3" maxlength="10000" required><?= $val('traitement') ?></textarea>
<label>Date et heure de consultation *</label><input type="datetime-local" name="date_consultation" required value="<?= e(!empty($consultation['date_consultation']) ? date('Y-m-d\TH:i', strtotime($consultation['date_consultation'])) : date('Y-m-d\TH:i')) ?>">
<div class="form-actions"><button class="btn btn-primary" type="submit">Enregistrer</button><a class="btn btn-ghost" href="index.php?action=my_consultations">Annuler</a></div>
</form></main><?php require_once FRONT_INC.'scripts.php'; ?></body></html>
