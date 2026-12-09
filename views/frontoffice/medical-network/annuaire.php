<?php
$pageTitle = 'Medical Network';
$currentPage = 'medical_network';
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
<section class="ux-hero"><small>01 / EXPLORER</small><h1>Trouvez votre accompagnement.</h1><p>Choisissez un spécialiste, explorez les cabinets et réservez à votre rythme.</p></section>
<?php if (isset($pros)): ?><details class="ux-panel" <?= ($spec!==''||$city!=='')?'open':'' ?>><summary>✦ Recherche personnalisée</summary><?php require __DIR__.'/match_panel.php'; ?></details><?php endif; ?>

<div class="ux-explore"><div>
    <section class="section-sm">

        <h2>Nos professionnels de santé</h2><div class="kh-filter"><label for="kh-directory-search">Trouvez votre professionnel</label><input id="kh-directory-search" type="search" placeholder="Nom, spécialité ou ville…"><p id="kh-filter-count" aria-live="polite"></p></div>

        <p>
            <?= count($professionals) ?> professionnel(s) disponible(s)
        </p>

        <?php if (empty($professionals)): ?>

            <div class="card">
                <h3>Aucun professionnel disponible</h3>
                <p>Veuillez réessayer ultérieurement.</p>
            </div>

        <?php else: ?>

            <div class="grid-3">

                <?php foreach ($professionals as $professional): ?>

                    <article class="card kh-pro-card">

                        <img
                            class="avatar lg"
                            src="<?= e(avatar_url($professional['photo'])) ?>"
                            alt="Photo du professionnel"
                        >

                        <h3>
                            <?= e($professional['username']) ?>
                        </h3>

                        <span class="badge">
                            Professionnel vérifié
                        </span>

                        <p>
                            <strong>Spécialité :</strong>
                            <?= e($professional['specialite'] ?? '') ?>
                        </p>

                        <p>
                            <strong>Ville :</strong>
                            <?= e($professional['ville'] ?? '') ?>
                        </p>

                        <p>
                            <strong>Horaires :</strong>
                            <?= e(substr($professional['horaire_debut'] ?? '', 0, 5)) ?>
                            -
                            <?= e(substr($professional['horaire_fin'] ?? '', 0, 5)) ?>
                        </p>

                        <p>
                            <?= e($professional['description'] ?? '') ?>
                        </p>

                        <a class="btn btn-outline-primary"
                           href="index.php?action=professional_details&id=<?= (int) $professional['id'] ?>">
                            Voir le profil
                        </a>

                        <?php if (($_SESSION['role'] ?? '') === 'user'): ?>

                            <a class="btn btn-primary"
                               href="index.php?action=appointment_booking&id=<?= (int) $professional['id'] ?>">
                                Prendre rendez-vous
                            </a>

                        <?php elseif (empty($_SESSION['user_id'])): ?>

                            <a class="btn btn-primary"
                               href="index.php?action=login">
                                Se connecter pour réserver
                            </a>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

</div><aside><?php require __DIR__.'/map_panel.php'; ?></aside></div></main>

<?php
require_once FRONT_INC . 'footer.php';
require_once FRONT_INC . 'scripts.php';
?>

<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script><script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script><script src="js/medical-tools.js"></script></body>
</html>