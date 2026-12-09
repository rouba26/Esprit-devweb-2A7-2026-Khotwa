<?php
$pageTitle = !empty($consultation) ? 'Modifier une consultation' : 'Nouvelle consultation';
$currentPage = 'medical';
$val = static fn(string $key, string $default = ''): string => e((string)($consultation[$key] ?? $default));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once BACK_INC . 'head.php'; ?>
</head>
<body>
<?php require_once BACK_INC . 'sidebar.php'; ?>
<main class="page narrow-lg">
    <section class="ux-hero">
        <small>ESPACE ADMINISTRATION</small>
        <h1><?= !empty($consultation) ? 'Modifier le compte rendu' : 'Nouvelle consultation' ?></h1>
        <p>Le compte rendu est associé à un rendez-vous terminé.</p>
    </section>

    <form class="card panel" method="post" action="index.php?action=admin_consultation_save" data-validate-form>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)($consultation['id'] ?? 0) ?>">

        <label for="appointment_id">Rendez-vous terminé *</label>
        <select id="appointment_id" name="appointment_id" required>
            <option value="">Sélectionner un rendez-vous</option>
            <?php foreach ($eligibleAppointments as $appointment): ?>
                <option value="<?= (int)$appointment['id'] ?>" <?= (int)($consultation['appointment_id'] ?? 0) === (int)$appointment['id'] ? 'selected' : '' ?>>
                    #<?= (int)$appointment['id'] ?> · <?= e($appointment['patient_name']) ?> · <?= e($appointment['date_rdv'] . ' ' . $appointment['heure']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="motif">Motif *</label>
        <input id="motif" name="motif" maxlength="255" required value="<?= $val('motif') ?>">

        <label for="symptomes">Symptômes / éléments rapportés *</label>
        <textarea id="symptomes" name="symptomes" rows="3" maxlength="10000" required><?= $val('symptomes') ?></textarea>

        <label for="diagnostic">Évaluation / diagnostic *</label>
        <textarea id="diagnostic" name="diagnostic" rows="3" maxlength="10000" required><?= $val('diagnostic') ?></textarea>

        <label for="traitement">Plan d'accompagnement / recommandations *</label>
        <textarea id="traitement" name="traitement" rows="3" maxlength="10000" required><?= $val('traitement') ?></textarea>

        <label for="date_consultation">Date et heure de consultation *</label>
        <input id="date_consultation" type="datetime-local" name="date_consultation" required value="<?= e(!empty($consultation['date_consultation']) ? date('Y-m-d\\TH:i', strtotime($consultation['date_consultation'])) : date('Y-m-d\\TH:i')) ?>">

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">Enregistrer</button>
            <a class="btn btn-ghost" href="index.php?action=admin_consultations">Annuler</a>
        </div>
    </form>
</main>
<?php require_once BACK_INC . 'footer.php'; ?>
<?php require_once BACK_INC . 'scripts.php'; ?>
</body>
</html>
