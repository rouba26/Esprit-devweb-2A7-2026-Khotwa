<?php
// Page "Statistiques" of Smart Orientation (back office)
$pageTitle = 'Smart Orientation · Statistiques';
$soAdminTab = 'stats';
$currentPage = 'orientation';
$isOrientationPage = true;

// biggest month (for the height of the bars)
$maxM = max(1, max($months));
// number of assessments (for the percentages)
$totN = max(1, array_sum($niveaux));
// text shown when a group is too small (anonymity)
$masked = '<span class="soa-masked">&lt; ' . (int) $k . ' : masqué</span>';
// color of each level
$levelColors = ['faible' => 'green', 'modere' => 'gold', 'eleve' => 'red'];

// biggest pattern (for the width of the bars)
$maxP = 1;
foreach ($patterns as $p) {
    if ($p['n'] > $maxP) {
        $maxP = $p['n'];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php include_once BACK_INC . 'head.php'; ?>
</head>
<body>
<?php include_once BACK_INC . 'sidebar.php'; ?>
<?php include __DIR__ . '/_nav.php'; ?>
<div class="stats-grid">
  <div class="stat-card stat"><div class="label">Évaluations</div><div class="value"><?= (int) $total ?></div></div>
  <?php foreach ($niveaux as $n => $c): ?><div class="stat-card stat"><div class="label">Niveau <?= e(SO_NIVEAUX[$n]) ?></div><div class="value <?= $levelColors[$n] ?>"><?= (int) $c ?></div><small class="hint"><?= round($c / $totN * 100) ?> %</small></div><?php endforeach; ?>
</div>
<div class="two-col">
  <div class="card panel"><h2>Activité · 6 derniers mois</h2>
    <div class="bars"><?php foreach ($months as $m => $c): ?><div class="bar"><span class="num"><?= $c ?></span><i style="height:<?= round($c / $maxM * 100) ?>%"></i><span class="lbl"><?= e(substr($m, 5)) ?>/<?= e(substr($m, 2, 2)) ?></span></div><?php endforeach; ?></div></div>
  <div class="card panel"><h2>Moyenne par catégorie</h2>
    <?php foreach (SO_CATEGORIES as $c => $lbl):
      // find the line of this category
      $row = null;
      foreach ($cats as $x) {
          if ($x['categorie'] === $c) {
              $row = $x;
              break;
          }
      } ?>
      <div class="soa-hbar"><span><?= e($lbl) ?></span>
        <?php if ($row && $row['n'] >= $k): ?><span><i style="width:<?= (float) $row['moyenne'] ?>%"></i></span><b><?= so_pct($row['moyenne']) ?></b>
        <?php else: ?><span></span><b><?= $masked ?></b><?php endif; ?></div>
    <?php endforeach; ?>
    <h2 class="so-mt" style="margin-top:18px">Modes d'évaluation</h2>
    <?php foreach ($modes as $m): ?><div class="soa-hbar sage"><span><?= so_cat($m['categorie']) ?> <small>(<?= e((string) $m['q_moy']) ?> q. en moyenne)</small></span><span><i style="width:<?= round($m['n'] / max(1, $total) * 100) ?>%"></i></span><b><?= (int) $m['n'] ?></b></div><?php endforeach; ?>
  </div>
</div>

<div class="soa-grid">
  <div class="card"><h2>Tendances détectées</h2>
    <?php foreach ($patterns as $p): ?>
      <div class="soa-hbar gold"><span><?= e($p['nom']) ?></span><?php if ($p['n'] >= $k): ?><span><i style="width:<?= round($p['n'] / $maxP * 100) ?>%"></i></span><b><?= (int) $p['n'] ?></b><?php else: ?><span></span><b><?= $masked ?></b><?php endif; ?></div>
    <?php endforeach; ?></div>
</div>

<div class="card panel"><h2>Répartition des réponses par question</h2>
  <p class="hint">Détail affiché uniquement pour les questions ayant au moins <?= (int) $k ?> réponses.</p>
  <?php foreach ($dist as $d): ?>
    <div class="soa-dist"><h3><?= so_cat($d['categorie']) ?> · <?= e($d['texte']) ?> <small class="hint">(<?= (int) $d['total'] ?>)</small></h3>
      <?php if ($d['total'] < $k): ?><?= $masked ?><?php else: ?>
        <div class="soa-stack"><?php foreach ($d['rep'] as $r): $w = round($r['n'] / $d['total'] * 100, 1); ?><i style="width:<?= $w ?>%" title="<?= e($r['reponse_label'] . ' : ' . $r['n']) ?>"><?php if ($w >= 8) { echo round($w) . '%'; } ?></i><?php endforeach; ?></div>
        <div class="soa-legend"><?php foreach ($d['rep'] as $r): ?><span><?= e($r['reponse_label']) ?> : <?= (int) $r['n'] ?></span><?php endforeach; ?></div>
      <?php endif; ?></div>
  <?php endforeach; ?>
  <?php if (!$dist): ?><p class="empty">Aucune réponse enregistrée.</p><?php endif; ?>
</div>
<?php include_once BACK_INC . 'footer.php'; ?>
<?php include_once BACK_INC . 'scripts.php'; ?>
</body>
</html>
