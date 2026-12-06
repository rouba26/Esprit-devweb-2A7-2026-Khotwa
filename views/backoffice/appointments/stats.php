<?php $pageTitle = 'Statistiques Medical Network'; $currentPage = 'medical'; ?>
<!DOCTYPE html><html lang="fr"><head><?php require BACK_INC . 'head.php'; ?></head><body>
<?php require BACK_INC . 'sidebar.php'; ?>
<div class="stats-grid"><?php foreach ($stats as $label => $value): ?><div class="stat-card"><div class="label"><?= e($label) ?></div><div class="value"><?= e((string)$value) ?></div></div><?php endforeach; ?></div>
<div class="card panel"><h2>Rendez-vous par mois</h2><?php $max = max(1, ...array_map(fn($r) => (int)$r['total'], $monthlyStats)); ?><?php foreach ($monthlyStats as $r): ?><p><?= e($r['mois']) ?> · <?= (int)$r['total'] ?></p><progress max="<?= $max ?>" value="<?= (int)$r['total'] ?>"></progress><?php endforeach; ?></div><div class="card panel"><h2>Professionnels les mieux évalués</h2><?php foreach ($topProfessionals as $r): ?><p><?= e($r['username']) ?> · <?= e((string)$r['moyenne']) ?>/5 (<?= (int)$r['total_avis'] ?> avis)</p><?php endforeach; ?></div>
<?php require BACK_INC . 'footer.php'; require BACK_INC . 'scripts.php'; ?>
<script src="js/medical-network.js"></script></body></html>