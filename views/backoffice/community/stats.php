<?php $pageTitle = 'Statistiques · Awareness & Community'; $currentPage = 'stats'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once BACK_INC . 'head.php'; ?></head>
<body>
<?php require_once BACK_INC . 'sidebar.php'; ?>
<?php $maxM = max(1, max($stats['months'])); ?>
<div class="stats-grid">
  <div class="stat-card stat"><div class="label">Campagnes</div><div class="value"><?= (int) $stats['campaigns'] ?></div></div>
  <div class="stat-card stat"><div class="label">En cours</div><div class="value green"><?= (int) $stats['en_cours'] ?></div></div>
  <div class="stat-card stat"><div class="label">Événements publiés</div><div class="value accent"><?= (int) $stats['events'] ?></div></div>
  <div class="stat-card stat"><div class="label">Annulés</div><div class="value red"><?= (int) $stats['annules'] ?></div></div>
  <div class="stat-card stat"><div class="label">Inscriptions</div><div class="value"><?= (int) $stats['inscrits'] ?></div></div>
  <div class="stat-card stat"><div class="label">Taux de remplissage</div><div class="value gold"><?= (int) $stats['fill'] ?> %</div></div>
</div>
<div class="two-col">
  <div class="card panel"><h2>Événements par mois · 6 derniers mois</h2>
    <div class="bars"><?php foreach ($stats['months'] as $m => $c): ?>
      <div class="bar"><span class="num"><?= $c ?></span><i style="height:<?= round($c / $maxM * 100) ?>%"></i><span class="lbl"><?= e(substr($m, 5)) ?>/<?= e(substr($m, 2, 2)) ?></span></div>
    <?php endforeach; ?></div></div>
  <div class="card panel"><h2>Top 5 · taux de remplissage</h2>
    <?php if (!$stats['top']): ?><p class="hint">Aucun événement.</p><?php endif; ?>
    <table class="tbl"><?php foreach ($stats['top'] as $t): ?>
      <tr><td><?= e($t['titre']) ?></td><td><?= (int) $t['nb_inscrits'] ?> / <?= (int) $t['capacite'] ?></td><td><b><?= (int) $t['taux'] ?> %</b></td></tr>
    <?php endforeach; ?></table></div>
</div>
<p class="hint">Statistiques agrégées : seuls des pseudos apparaissent dans les listes d'inscrits.</p>
<?php require_once BACK_INC . 'footer.php'; require_once BACK_INC . 'scripts.php'; ?>
</body>
</html>
