<?php
$pageTitle = 'Mon agenda';
$currentPage = 'medical_network';

$groupedAppointments = [];

foreach ($appointments as $rdv) {
    $groupedAppointments[$rdv['date_rdv']][] = $rdv;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once FRONT_INC . 'head.php'; ?><link rel="stylesheet" href="css/medical-tools.css">
</head>

<body id="top">

<?php
require_once FRONT_INC . 'spinner.php';
require_once FRONT_INC . 'navbar.php';
?>

<main class="page kh-medical">

    <?php render_flashes(); ?>
<?php require __DIR__.'/calendar_panel.php'; ?>

    <section class="section-sm kh-intro">

        <h1>Mon agenda</h1>
        <div class="card"><label>Filtrer par date <input type="date" id="agenda-date"></label><button type="button" id="agenda-reset">Toutes les dates</button></div>

        <p>Organisez vos consultations confirmées.</p>

        <a class="btn btn-primary"
           href="index.php?action=professional_appointments">
            Mes demandes
        </a>

        <a class="btn btn-outline-primary"
           href="index.php?action=dashboard">
            Mon espace
        </a>

    </section>

    <section class="section-sm">

        <div class="grid-3">

            <div class="card">

                <h3>Consultations confirmées</h3>

                <h2><?= count($appointments) ?></h2>

            </div>

            <div class="card">

                <h3>Consultations en ligne</h3>

                <h2>
                    <?= count(array_filter(
                        $appointments,
                        fn($rdv) => $rdv['mode'] === 'en_ligne'
                    )) ?>
                </h2>

            </div>

            <div class="card">

                <h3>Consultations en présentiel</h3>

                <h2>
                    <?= count(array_filter(
                        $appointments,
                        fn($rdv) => $rdv['mode'] === 'presentiel'
                    )) ?>
                </h2>

            </div>

        </div>

    </section>

    <section class="section-sm">

        <h2>Planning des consultations</h2><div class="card kh-calendar-layout"><div id="medical-calendar" data-events="<?= e(json_encode(array_values($appointments))) ?>"></div><aside class="kh-day-panel"><small>FOCUS</small><h3 id="kh-day-title">Prochaines consultations</h3><div id="kh-day-events"></div></aside></div>

        <?php if (empty($groupedAppointments)): ?>

            <div class="card">

                <h3>Aucune consultation confirmée</h3>

                <p>Votre agenda est actuellement vide.</p>

            </div>

        <?php else: ?>

            <?php foreach ($groupedAppointments as $date => $rendezVous): ?>

                <div class="card mb-4" data-agenda-day="<?= e($date) ?>">

                    <h2>
                        <?= e(date('d/m/Y', strtotime($date))) ?>
                    </h2>

                    <?php foreach ($rendezVous as $rdv): ?>

                        <?php
                        $debut = new DateTime(
                            $rdv['date_rdv'] . ' ' . $rdv['heure']
                        );

                        $fin = (clone $debut)->modify('+30 minutes');
                        ?>

                        <article class="card mb-3">

                            <h3>
                                <?= e($debut->format('H:i')) ?>
                                -
                                <?= e($fin->format('H:i')) ?>
                            </h3>

                            <p>
                                <strong>Patient :</strong>
                                <?= e($rdv['patient_name']) ?>
                            </p>

                            <p>
                                <strong>Mode :</strong>
                                <?= $rdv['mode'] === 'en_ligne'
                                    ? 'Consultation en ligne'
                                    : 'Consultation en présentiel' ?>
                            </p>

                            <span class="badge badge-confirme">
                                Confirmé
                            </span>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

<?php if(isset($off)): ?><details class="ux-panel"><summary>Gérer mes indisponibilités</summary><?php require __DIR__.'/off_panel.php'; ?></details><?php endif; ?></main>

<?php
require_once FRONT_INC . 'footer.php';
require_once FRONT_INC . 'scripts.php';
?>

<script src="js/medical-network.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script><script src="js/medical-tools.js"></script><script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script><script src="js/medical-tools.js"></script></body>
</html>