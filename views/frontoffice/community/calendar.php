<?php $pageTitle = 'Calendrier'; $currentPage = 'events'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="">
<?php require_once FRONT_INC . 'spinner.php'; require_once FRONT_INC . 'navbar.php'; ?>
<main class="page">
  <?php render_flashes(); ?>
  <h1>Calendrier des événements</h1>
  <p class="hint"><a href="index.php?action=events">← Liste des événements</a></p>
  <div class="cal-nav">
    <a class="btn btn-sm" href="index.php?action=calendar&amp;month=<?= e($prev) ?>">← Mois précédent</a>
    <strong><?= e($label) ?></strong>
    <a class="btn btn-sm" href="index.php?action=calendar&amp;month=<?= e($next) ?>">Mois suivant →</a>
  </div>
  <table class="cal">
    <thead><tr><?php foreach (['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $d): ?><th><?= $d ?></th><?php endforeach; ?></tr></thead>
    <tbody><tr>
    <?php
    $cell = 0;
    for ($i = 0; $i < $offset; $i++) { echo '<td class="off"></td>'; $cell++; }
    for ($d = 1; $d <= $daysInMonth; $d++) {
        if ($cell > 0 && $cell % 7 === 0) { echo '</tr><tr>'; }
        $key = $month . '-' . sprintf('%02d', $d);
        echo '<td' . ($key === date('Y-m-d') ? ' class="today"' : '') . '><span class="d">' . $d . '</span>';
        foreach ($byDay[$key] ?? [] as $ev) {
            echo '<a href="index.php?action=event&amp;id=' . (int) $ev['id'] . '">' . e(substr($ev['heure'], 0, 5) . ' ' . $ev['titre']) . '</a>';
        }
        echo '</td>';
        $cell++;
    }
    while ($cell % 7 !== 0) { echo '<td class="off"></td>'; $cell++; }
    ?>
    </tr></tbody>
  </table>
</main>
<?php require_once FRONT_INC . 'footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
</body>
</html>
