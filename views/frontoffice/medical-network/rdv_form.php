<?php
$pageTitle = 'Prendre rendez-vous';
$currentPage = 'medical_network';

$debut = strtotime($professional['horaire_debut']);
$fin = strtotime($professional['horaire_fin']);
$creneaux = [];

if ($debut !== false && $fin !== false) {
    $debut = (int) (ceil($debut / 1800) * 1800);

    for ($heure = $debut; $heure + 1800 <= $fin; $heure += 1800) {
        $creneaux[] = date('H:i', $heure);
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once FRONT_INC . 'head.php'; ?>
</head>

<body id="top">

<?php
require_once FRONT_INC . 'spinner.php';
require_once FRONT_INC . 'navbar.php';
?>

<main class="page kh-medical">

    <?php render_flashes(); ?>

    <a class="btn btn-outline-primary"
       href="index.php?action=professional_details&id=<?= (int) $professional['id'] ?>">
        Retour au profil
    </a>

    <section class="section-sm kh-intro">

        <h1>Prendre rendez-vous</h1>

        <div class="card">

            <img class="avatar lg"
                 src="<?= e(avatar_url($professional['photo'])) ?>"
                 alt="Photo du professionnel">

            <h2><?= e($professional['username']) ?></h2>

            <p><?= e($professional['specialite'] ?? '') ?></p>

            <p><?= e($professional['ville'] ?? '') ?></p>

            <p>
                Durée de consultation : 30 minutes
            </p>

        </div>

    </section>

    <section class="section-sm">

        <div class="card">

            <h2>Informations du rendez-vous</h2>

            <form id="appointmentForm"
                  method="POST"
                  action="index.php?action=appointment_create"
                  novalidate>

                <?= csrf_field() ?>

                <input type="hidden"
                       name="professional_id"
                       value="<?= (int) $professional['id'] ?>">

                <div class="mb-3">

                    <label for="date_rdv">
                        Date du rendez-vous
                    </label>

                    <input type="date"
                           class="form-control"
                           id="date_rdv"
                           name="date_rdv">

                    <small id="dateError"
                           class="text-danger"></small>

                </div>

                <div class="mb-3">

                    <label for="heure">
                        Heure du rendez-vous
                    </label>

                    <select class="form-select"
                            id="heure"
                            name="heure">

                        <option value="">
                            Choisir un créneau
                        </option>

                        <?php foreach ($creneaux as $creneau): ?>

                            <option value="<?= e($creneau) ?>">
                                <?= e($creneau) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <div id="smart-slots" class="smart-slots" aria-live="polite"></div><small id="heureError"
                           class="text-danger"></small>

                </div>

                <div class="mb-3">

                    <label for="mode">
                        Mode de consultation
                    </label>

                    <select class="form-select"
                            id="mode"
                            name="mode">

                        <option value="">
                            Choisir un mode
                        </option>

                        <option value="presentiel">
                            Consultation en présentiel
                        </option>

                        <option value="en_ligne">
                            Consultation en ligne
                        </option>

                    </select>

                    <small id="modeError"
                           class="text-danger"></small>

                </div>

                <div class="mb-3">

                    <label for="motif">
                        Motif de consultation (facultatif)
                    </label>

                    <textarea class="form-control"
                              id="motif"
                              name="motif"
                              rows="4"
                              placeholder="Décrivez brièvement votre demande"></textarea>

                    <small id="motifError"
                           class="text-danger"></small>

                </div>

                <p>
                    Votre demande sera envoyée au professionnel
                    pour confirmation.
                </p>

                <button type="submit"
                        class="btn btn-primary">
                    Confirmer la réservation
                </button>

                <a class="btn btn-outline-secondary"
                   href="index.php?action=medical_network">
                    Annuler
                </a>

            </form>

        </div>

    </section>

</main>

<?php
require_once FRONT_INC . 'footer.php';
require_once FRONT_INC . 'scripts.php';
?>

<script src="js/medical-network.js"></script>

</body>
</html>