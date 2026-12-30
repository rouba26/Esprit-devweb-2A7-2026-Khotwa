<?php
// Page "Comparaison" of two assessments (user space)
$pageTitle = 'Comparison';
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
<header class="so-head-row"><div><p class="so-sub">Progress comparison</p>
  <h1><?= so_date($a->getCreatedAt()) ?> → <?= so_date($b->getCreatedAt()) ?></h1>
  <p class="so-muted"><?= so_cat($a->getCategorie()) ?> → <?= so_cat($b->getCategorie()) ?>, <?= (int) $cmp['jours'] ?> day(s) apart</p></div>
  <a class="btn btn-ghost" href="index.php?action=so_result&amp;id=<?= $b->getId() ?>">Back to the result</a></header>

<div class="so-dash">
  <div class="so-tile"><span>Overall score</span><strong><?= so_pct($a->getPourcentage()) ?> → <?= so_pct($b->getPourcentage()) ?></strong><?= so_delta($cmp['global']) ?></div>
  <div class="so-tile"><span>Level</span><strong><?= so_level($cmp['niveau'][0]) ?> → <?= so_level($cmp['niveau'][1]) ?></strong></div>
  <div class="so-tile"><span>Changed answers</span><strong><?= count($cmp['changes']) ?></strong><small><?= (int) $cmp['jours'] ?> day(s) apart</small></div>
</div>

<div class="so-cols or-book">
  <section class="or-page or-left"><h2>By category</h2>
    <table class="so-table"><thead><tr><th>Category</th><th>Before</th><th>After</th><th>Difference</th></tr></thead><tbody>
    <?php foreach ($cmp['categories'] as $c => $v): ?><tr><td><?= so_cat($c) ?></td><td><?= so_pct($v['avant']) ?></td><td><?= so_pct($v['apres']) ?></td><td><?= so_delta($v['delta']) ?></td></tr><?php endforeach; ?></tbody></table>
    <h2 class="so-mt">By dimension</h2>
    <table class="so-table"><thead><tr><th>Dimension</th><th>Before</th><th>After</th><th>Difference</th></tr></thead><tbody>
    <?php foreach ($cmp['dimensions'] as $d => $v): ?><tr><td><?= so_dim($d) ?></td><td><?= so_pct($v['avant']) ?></td><td><?= so_pct($v['apres']) ?></td><td><?= so_delta($v['delta']) ?></td></tr><?php endforeach; ?></tbody></table>
  </section>
  <section class="or-page or-right">
    <div class="so-card"><h2>What is improving</h2>
      <?php if (!$improved && !$cmp['patterns']['disparus']): ?><p class="so-muted">No clear improvement over this period.</p><?php endif; ?>
      <ul><?php foreach ($improved as $d => $v): ?><li><?= so_dim($d) ?> <?= so_delta($v['delta']) ?></li><?php endforeach; ?>
        <?php foreach ($cmp['patterns']['disparus'] as $p): ?><li>The trend “<?= e($p) ?>” no longer stands out</li><?php endforeach; ?></ul></div>
    <div class="so-card"><h2>To keep an eye on</h2>
      <?php if (!$worse && !$cmp['patterns']['nouveaux'] && !$cmp['persistants']): ?><p class="so-muted">Nothing in particular.</p><?php endif; ?>
      <ul><?php foreach ($worse as $d => $v): ?><li><?= so_dim($d) ?> <?= so_delta($v['delta']) ?></li><?php endforeach; ?>
        <?php foreach ($cmp['patterns']['nouveaux'] as $p): ?><li>New trend: “<?= e($p) ?>”</li><?php endforeach; ?>
        <?php foreach ($cmp['persistants'] as $d): ?><li>Ongoing difficulty: <?= so_dim($d) ?> (≥ 50% in both assessments)</li><?php endforeach; ?>
        <?php foreach ($cmp['patterns']['persistants'] as $p): ?><li>Trend still present: “<?= e($p) ?>”</li><?php endforeach; ?></ul></div>
  </section>
</div>
<div class="so-card or-changed"><h2>Answers that changed (<?= count($cmp['changes']) ?>)</h2>
      <?php if (!$cmp['changes']): ?><p class="so-muted">None of the shared answers changed.</p><?php endif; ?>
      <ul class="so-changes"><?php foreach ($cmp['changes'] as $ch): ?>
        <li><strong><?= e($ch['question_texte']) ?></strong><br><?= e($ch['avant']) ?> → <?= e($ch['apres']) ?> <?php if ((float) $ch['coefficient'] > 0) { echo so_delta(((int) $ch['vb'] - (int) $ch['va']) * (float) $ch['coefficient']); } ?></li><?php endforeach; ?></ul></div>
<?php include __DIR__ . '/_page_bottom.php'; ?>
