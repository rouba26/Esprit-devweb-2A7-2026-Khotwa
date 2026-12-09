<?php
$pageTitle = 'Mes rendez-vous';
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
    <?php require_once FRONT_INC . 'head.php'; ?><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css"><link rel="stylesheet" href="css/medical-tools.css">
</head>

<body id="top">

<?php
require_once FRONT_INC . 'spinner.php';
require_once FRONT_INC . 'navbar.php';
?>

<main class="page kh-medical">

    <?php render_flashes(); ?>
<section class="ux-hero"><small>02 / MON PLANNING</small><h1>Mes rendez-vous</h1><p>Retrouvez vos consultations, tickets et demandes au même endroit.</p><a class="btn btn-primary" href="index.php?action=medical_network">Nouveau rendez-vous ↗</a></section>
<?php require __DIR__.'/calendar_panel.php'; ?>
<div class="ux-tabs" aria-label="Filtrer les rendez-vous"><button type="button" data-ux-filter="all" aria-pressed="true">Tous</button><button type="button" data-ux-filter="confirme">Confirmés</button><button type="button" data-ux-filter="en_attente">En attente</button><button type="button" data-ux-filter="history">Historique</button></div><p id="ux-empty" hidden>Aucun rendez-vous dans cette catégorie.</p>
    <section class="section-sm">

        <?php if (empty($appointments)): ?>

            <div class="card">
                <h3>Aucun rendez-vous</h3>
                <p>Vous n'avez pas encore réservé de consultation.</p>
            </div>

        <?php else: ?>

            <?php foreach ($appointments as $rdv): ?>

                <?php
                $dateRdv = new DateTime(
                    $rdv['date_rdv'] . ' ' . $rdv['heure']
                );

                $isFuture = $dateRdv > new DateTime();

                $canEdit = $rdv['statut'] === 'en_attente'
                    && $dateRdv >= new DateTime('+24 hours');
                ?>

                <article class="card mb-4" data-ux-status="<?= e($rdv['statut']) ?>">

                    <h2>
                        <?= e($rdv['professional_name']) ?>
                    </h2>

                    <p><?= e($rdv['specialite'] ?? '') ?></p>

                    <p>
                        <strong>Ville :</strong>
                        <?= e($rdv['ville'] ?? '') ?>
                    </p>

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
                        <strong>Statut :</strong>

                        <span class="badge badge-<?= e($rdv['statut']) ?>">
                            <?= e($statuts[$rdv['statut']] ?? $rdv['statut']) ?>
                        </span>
                    </p>

                    <p>
                        <strong>Motif :</strong>
                        <?= nl2br(e($rdv['motif'] ?? '')) ?>
                    </p>

                    <?php if ($canEdit): ?>

                        <details class="mb-3">

                            <summary class="btn btn-outline-primary">
                                Modifier
                            </summary>

                            <form method="POST"
                                  class="appointment-edit-form"
                                  action="index.php?action=appointment_update"
                                  novalidate>

                                <?= csrf_field() ?>

                                <input type="hidden"
                                       name="id"
                                       value="<?= (int) $rdv['id'] ?>">

                                <div class="mb-3">

                                    <label>Nouvelle date</label>

                                    <input type="date"
                                           class="form-control"
                                           name="date_rdv"
                                           value="<?= e($rdv['date_rdv']) ?>">

                                </div>

                                <div class="mb-3">

                                    <label>Nouvelle heure</label>

                                    <input type="time"
                                           class="form-control"
                                           name="heure"
                                           step="1800"
                                           value="<?= e(substr($rdv['heure'], 0, 5)) ?>">

                                </div>

                                <div class="mb-3">

                                    <label>Mode de consultation</label>

                                    <select name="mode"
                                            class="form-select">

                                        <option value="presentiel"
                                            <?= $rdv['mode'] === 'presentiel' ? 'selected' : '' ?>>
                                            Présentiel
                                        </option>

                                        <option value="en_ligne"
                                            <?= $rdv['mode'] === 'en_ligne' ? 'selected' : '' ?>>
                                            En ligne
                                        </option>

                                    </select>

                                </div>

                                <div class="mb-3">

                                    <label>Motif</label>

                                    <textarea name="motif"
                                              class="form-control"
                                              rows="3"><?= e($rdv['motif'] ?? '') ?></textarea>

                                </div>

                                <p class="text-danger form-error"></p>

                                <button type="submit"
                                        class="btn btn-primary">
                                    Enregistrer les modifications
                                </button>

                            </form>

                        </details>

                    <?php endif; ?>

                    <?php if ($isFuture && in_array(
                        $rdv['statut'],
                        ['en_attente', 'confirme'],
                        true
                    )): ?>

                        <form method="POST"
                              class="medical-confirm-form"
                              data-confirm="Voulez-vous annuler ce rendez-vous ?"
                              action="index.php?action=appointment_cancel">

                            <?= csrf_field() ?>

                            <input type="hidden"
                                   name="id"
                                   value="<?= (int) $rdv['id'] ?>">

                            <button type="submit"
                                    class="btn btn-warning">
                                Annuler le rendez-vous
                            </button>

                        </form>

                    <?php endif; ?>

                    <?php if (in_array(
                        $rdv['statut'],
                        ['annule', 'refuse'],
                        true
                    )): ?>

                        <form method="POST"
                              class="medical-confirm-form"
                              data-confirm="Voulez-vous supprimer définitivement ce rendez-vous ?"
                              action="index.php?action=appointment_delete">

                            <?= csrf_field() ?>

                            <input type="hidden"
                                   name="id"
                                   value="<?= (int) $rdv['id'] ?>">

                            <button type="submit"
                                    class="btn btn-danger">
                                Supprimer
                            </button>

                        </form>

                    <?php endif; ?>

                    <?php if ($rdv['mode'] === 'en_ligne' && $rdv['statut'] === 'confirme'): ?>
<a class="btn btn-primary" href="index.php?action=medical_video&amp;id=<?= (int)$rdv['id'] ?>" target="_blank" rel="noopener noreferrer">Rejoindre la consultation vidéo (test)</a>
<?php endif; ?>
</article><?php endforeach; ?>

        <?php endif; ?>

    </section>

</main>

<?php
require_once FRONT_INC . 'footer.php';
require_once FRONT_INC . 'scripts.php';
?>

<script src="js/medical-network.js"></script>

<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script><script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script><script src="js/medical-tools.js"></script></body>
</html>