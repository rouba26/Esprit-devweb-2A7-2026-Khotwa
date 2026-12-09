<?php
// Page "Comparaison" of two assessments (user space)
$pageTitle = 'Comparaison';
$soTab = 'resultat';

// dimensions that changed by 5 points or more
$improved = [];
$worse = [];
foreach ($cmp['dimensions'] as $d => $v) {
    if ($v['delta'] !== null && $v['delta'] <= -5) {
        $improved[$d] = $v;
    }
    if ($v['delta'] !== null && $v['delta'] >= 5) {
        $worse[$d] = $v;
    }
}
?>
<?php include __DIR__ . '/_page_top.php'; ?>
<header class="so-head-row"><div><span class="so-kicker">Smart Progress Comparison</span>
  <h1><?= so_date($a->getCreatedAt()) ?> → <?= so_date($b->getCreatedAt()) ?></h1>
  <p class="so-muted"><?= so_cat($a->getCategorie()) ?> → <?= so_cat($b->getCategorie()) ?> · <?= (int) $cmp['jours'] ?> jour(s) d'écart</p></div>
  <a class="btn btn-ghost" href="index.php?action=so_result&amp;id=<?= $b->getId() ?>">← Retour au résultat</a></header>

<div class="so-dash">
  <div class="so-tile"><span>Score global</span><strong><?= so_pct($a->getPourcentage()) ?> → <?= so_pct($b->getPourcentage()) ?></strong><?= so_delta($cmp['global']) ?></div>
  <div class="so-tile"><span>Niveau</span><strong><?= so_level($cmp['niveau'][0]) ?> → <?= so_level($cmp['niveau'][1]) ?></strong></div>
  <div class="so-tile"><span>Réponses modifiées</span><strong><?= count($cmp['changes']) ?></strong><small><?= (int) $cmp['jours'] ?> jour(s) d'écart</small></div>
</div>

<div class="so-cols">
  <section class="so-card"><h2>Par catégorie</h2>
    <table class="so-table"><thead><tr><th>Catégorie</th><th>Avant</th><th>Après</th><th>Écart</th></tr></thead><tbody>
    <?php foreach ($cmp['categories'] as $c => $v): ?><tr><td><?= so_cat($c) ?></td><td><?= so_pct($v['avant']) ?></td><td><?= so_pct($v['apres']) ?></td><td><?= so_delta($v['delta']) ?></td></tr><?php endforeach; ?></tbody></table>
    <h2 class="so-mt">Par dimension</h2>
    <table class="so-table"><thead><tr><th>Dimension</th><th>Avant</th><th>Après</th><th>Écart</th></tr></thead><tbody>
    <?php foreach ($cmp['dimensions'] as $d => $v): ?><tr><td><?= so_dim($d) ?></td><td><?= so_pct($v['avant']) ?></td><td><?= so_pct($v['apres']) ?></td><td><?= so_delta($v['delta']) ?></td></tr><?php endforeach; ?></tbody></table>
  </section>
  <section>
    <div class="so-card"><h2>Ce qui s'améliore</h2>
      <?php if (!$improved && !$cmp['patterns']['disparus']): ?><p class="so-muted">Pas d'amélioration nette sur cette période.</p><?php endif; ?>
      <ul><?php foreach ($improved as $d => $v): ?><li><?= so_dim($d) ?> <?= so_delta($v['delta']) ?></li><?php endforeach; ?>
        <?php foreach ($cmp['patterns']['disparus'] as $p): ?><li>La tendance « <?= e($p) ?> » ne ressort plus</li><?php endforeach; ?></ul></div>
    <div class="so-card"><h2>À surveiller</h2>
      <?php if (!$worse && !$cmp['patterns']['nouveaux'] && !$cmp['persistants']): ?><p class="so-muted">Rien de particulier.</p><?php endif; ?>
      <ul><?php foreach ($worse as $d => $v): ?><li><?= so_dim($d) ?> <?= so_delta($v['delta']) ?></li><?php endforeach; ?>
        <?php foreach ($cmp['patterns']['nouveaux'] as $p): ?><li>Nouvelle tendance : « <?= e($p) ?> »</li><?php endforeach; ?>
        <?php foreach ($cmp['persistants'] as $d): ?><li>Difficulté persistante : <?= so_dim($d) ?> (≥ 50 % aux deux évaluations)</li><?php endforeach; ?>
        <?php foreach ($cmp['patterns']['persistants'] as $p): ?><li>Tendance toujours présente : « <?= e($p) ?> »</li><?php endforeach; ?></ul></div>
    <div class="so-card"><h2>Réponses qui ont changé (<?= count($cmp['changes']) ?>)</h2>
      <?php if (!$cmp['changes']): ?><p class="so-muted">Aucune réponse commune n'a changé.</p><?php endif; ?>
      <ul class="so-changes"><?php foreach ($cmp['changes'] as $ch): ?>
        <li><strong><?= e($ch['question_texte']) ?></strong><br><?= e($ch['avant']) ?> → <?= e($ch['apres']) ?> <?php if ((float) $ch['coefficient'] > 0) { echo so_delta(((int) $ch['vb'] - (int) $ch['va']) * (float) $ch['coefficient']); } ?></li><?php endforeach; ?></ul></div>
  </section>
</div>
<?php include __DIR__ . '/_page_bottom.php'; ?>
