<?php
$pageTitle = 'Mes demandes de rendez-vous';
$currentPage = 'medical_network';

$statuts = [
    'en_attente' => 'En attente',
    'confirme' => 'Confirmé',
    'refuse' => 'Refusé',
    'annule' => 'Annulé',
    'termine' => 'Terminé'
];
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
<a class="btn btn-outline-primary" href="index.php?action=professional_agenda">Mon agenda ↗</a>

    <section class="section-sm kh-intro">

        <h1>Mes demandes de rendez-vous</h1>

        <p>
            Consultez et gérez les demandes de vos patients.
        </p>

        <a class="btn btn-primary"
           href="index.php?action=professional_agenda">
            Mon agenda
        </a>

        <a class="btn btn-outline-primary"
           href="index.php?action=dashboard">
            Mon espace
        </a>

    </section>

    <section class="section-sm">

        <?php if (empty($appointments)): ?>

            <div class="card">

                <h3>Aucune demande</h3>

                <p>
                    Vous n'avez pas encore reçu de rendez-vous.
                </p>

            </div>

        <?php else: ?>

            <?php foreach ($appointments as $rdv): ?>

                <?php
                $dateRdv = new DateTime(
                    $rdv['date_rdv'] . ' ' . $rdv['heure']
                );

                $finRdv = (clone $dateRdv)->modify('+30 minutes');

                $now = new DateTime();
                ?>

                <article class="card mb-4">

                    <h2>
                        <?= e($rdv['patient_name']) ?>
                    </h2>

                    <p>
                        <strong>Date :</strong>
                        <?= e($dateRdv->format('d/m/Y')) ?>
                    </p>

                    <p>
                        <strong>Heure :</strong>
                        <?= e($dateRdv->format('H:i')) ?>
                    </p>

                    <p>
                        <strong>Mode :</strong>
                        <?= $rdv['mode'] === 'en_ligne'
                            ? 'En ligne' : 'Présentiel' ?>
                    </p>

                    <p>
                        <strong>Motif :</strong>
                        <?= nl2br(e($rdv['motif'] ?? '')) ?>
                    </p>

                    <p>
                        <strong>Statut :</strong>

                        <span class="badge badge-<?= e($rdv['statut']) ?>">
                            <?= e($statuts[$rdv['statut']] ?? $rdv['statut']) ?>
                        </span>

                    </p>

                    <?php if ($rdv['statut'] === 'en_attente'): ?>

                        <?php if ($dateRdv > $now): ?>

                            <form method="POST"
                                  class="medical-confirm-form"
                                  data-confirm="Confirmer ce rendez-vous ?"
                                  action="index.php?action=appointment_status">

                                <?= csrf_field() ?>

                                <input type="hidden"
                                       name="id"
                                       value="<?= (int) $rdv['id'] ?>">

                                <input type="hidden"
                                       name="statut"
                                       value="confirme">

                                <button type="submit"
                                        class="btn btn-success">
                                    Accepter
                                </button>

                            </form>

                        <?php endif; ?>

                        <form method="POST"
                              class="medical-confirm-form"
                              data-confirm="Refuser ce rendez-vous ?"
                              action="index.php?action=appointment_status">

                            <?= csrf_field() ?>

                            <input type="hidden"
                                   name="id"
                                   value="<?= (int) $rdv['id'] ?>">

                            <input type="hidden"
                                   name="statut"
                                   value="refuse">

                            <button type="submit"
                                    class="btn btn-danger">
                                Refuser
                            </button>

                        </form>

                    <?php elseif ($rdv['statut'] === 'confirme'): ?>

                        <?php if ($finRdv <= $now): ?>

                            <form method="POST"
                                  class="medical-confirm-form"
                                  data-confirm="Marquer cette consultation comme terminée ?"
                                  action="index.php?action=appointment_status">

                                <?= csrf_field() ?>

                                <input type="hidden"
                                       name="id"
                                       value="<?= (int) $rdv['id'] ?>">

                                <input type="hidden"
                                       name="statut"
                                       value="termine">

                                <button type="submit"
                                        class="btn btn-primary">
                                    Marquer comme terminé
                                </button>

                            </form>

                        <?php else: ?>

                            <p>
                                Consultation confirmée.
                            </p>

                        <?php endif; ?>

                    <?php endif; ?>

                </article>

            <?php if ($rdv['mode'] === 'en_ligne' && $rdv['statut'] === 'confirme'): ?>
<a class="btn btn-primary" href="index.php?action=medical_video&amp;id=<?= (int)$rdv['id'] ?>" target="_blank" rel="noopener noreferrer">Rejoindre la consultation vidéo (test)</a>
<?php endif; ?>
<?php endforeach; ?>

        <?php endif; ?>

    </section>

</main>

<?php
require_once FRONT_INC . 'footer.php';
require_once FRONT_INC . 'scripts.php';
?>

<script src="js/medical-network.js"></script>

</body>
</html>