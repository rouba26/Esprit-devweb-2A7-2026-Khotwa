<?php
$pageTitle = $professional['username'];
$currentPage = 'medical_network';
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
       href="index.php?action=medical_network">
        Retour aux professionnels
    </a>

    <section class="section-sm kh-intro">

        <div class="card">

            <img class="avatar lg"
                 src="<?= e(avatar_url($professional['photo'])) ?>"
                 alt="Photo du professionnel">

            <h1><?= e($professional['username']) ?></h1>

            <span class="badge">
                Professionnel vérifié
            </span>

            <h3><?= e($professional['specialite'] ?? '') ?></h3>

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

            <h2>À propos</h2>

            <p>
                <?= nl2br(e($professional['description'] ?? '')) ?>
            </p>

            <h2>Consultations proposées</h2>

            <p>Consultation en présentiel</p>
            <p>Consultation en ligne</p>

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

        </div>

    </section>


</main>

<?php
require_once FRONT_INC . 'footer.php';
require_once FRONT_INC . 'scripts.php';
?>

</body>
</html>
