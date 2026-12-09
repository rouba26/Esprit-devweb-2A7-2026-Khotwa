<?php $pageTitle = 'Statistiques · Soutien'; $currentPage = 'support_stats'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once BACK_INC . 'head.php'; ?><link rel="stylesheet" href="css/support.css"></head>
<body>
<?php require_once BACK_INC . 'sidebar.php'; ?>
<?php $maxW = max(1, max($stats['weeks'])); $maxG = max(1, (int) max(array_column($stats['byGroup'] ?: [['c' => 0]], 'c'))); ?>
<div class="stats-grid">
  <div class="stat-card stat"><div class="label">Groupes actifs</div><div class="value"><?= (int) $stats['groupesActifs'] ?></div></div>
  <div class="stat-card stat"><div class="label">Messages publics</div><div class="value accent"><?= (int) $stats['posts'] ?></div></div>
  <a class="stat-card stat link" href="index.php?action=admin_support_moderation&amp;statut=signale"><div class="label">Signalés</div><div class="value gold"><?= (int) $stats['signales'] ?></div></a>
  <a class="stat-card stat link" href="index.php?action=admin_support_moderation&amp;statut=masque"><div class="label">Masqués</div><div class="value red"><?= (int) $stats['masques'] ?></div></a>
  <div class="stat-card stat"><div class="label">Part d'anonymes</div><div class="value"><?= (int) $stats['partAnonymes'] ?> %</div></div>
</div>
<div class="two-col">
  <div class="card panel"><h2>Messages par groupe</h2>
    <table class="tbl"><tbody>
    <?php if (!$stats['byGroup']): ?><tr><td class="empty">Aucun groupe.</td></tr><?php endif; ?>
    <?php foreach ($stats['byGroup'] as $g): ?>
      <tr><td><?= e($g['nom']) ?></td><td style="width:45%"><div class="sp-hbar" style="width:<?= (int) round($g['c'] / $maxG * 100) ?>%"></div></td><td><?= (int) $g['c'] ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <div class="card panel"><h2>Signalements · 8 dernières semaines</h2>
    <div class="bars alt"><?php foreach ($stats['weeks'] as $yw => $c): ?>
      <div class="bar"><span class="num"><?= (int) $c ?></span><i style="height:<?= (int) round($c / $maxW * 100) ?>%"></i><span class="lbl">S<?= e(substr((string) $yw, 4)) ?></span></div>
    <?php endforeach; ?></div>
    <p class="hint">Regroupés par semaine de publication du message signalé.</p></div>
</div>
<p class="hint">Statistiques agrégées : capsules et « Mon futur moi » sont exclus.</p>
<?php require_once BACK_INC . 'footer.php'; require_once BACK_INC . 'scripts.php'; ?>
</body>
</html>
