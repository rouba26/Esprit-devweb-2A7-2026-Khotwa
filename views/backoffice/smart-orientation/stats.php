<?php /* Attend : $total, $months, $niveaux, $cats, $dist, $patterns, $modes, $k (fewest people needed to show a detail) */
ad_open('Smart Orientation', 'How the self-assessments are used. Totals only; a detail stays hidden while fewer than ' . (int) $k . ' answers exist.');
$avg = array_column($cats, null, 'categorie'); $low = static fn(int $n): bool => $n < $k; ?>
<?php $list = [['Self-assessments', (int) $total, ad_url('admin_so_assessments')]]; foreach ($niveaux as $n => $c) { $list[] = [SO_NIVEAUX[$n] . ' level', (int) $c, ad_url('admin_so_assessments', ['niveau' => $n]), $total ? round($c / $total * 100) . '% of them' : '']; } ad_nums($list); ?>
<div class="two">
  <section class="box"><h2>Self-assessments, last 6 months</h2><?php ad_cols(ad_months($months), 'self-assessments'); ?></section>
  <section class="box"><h2>Average score by topic</h2><?php ad_bars(array_map(static function ($c, $l) use ($avg, $low) { $r = $avg[$c] ?? null; return $r && !$low((int) $r['n']) ? [$l, (float) $r['moyenne'], ad_num($r['moyenne']) . '%'] : [$l, null]; }, array_keys(SO_CATEGORIES), SO_CATEGORIES), 100); ?>
    <h2 style="margin-top:1.4rem">Kind of self-assessment</h2><?php ad_bars(array_map(static fn($m) => [SO_MODES[$m['categorie']] ?? $m['categorie'], (int) $m['n'], (int) $m['n'] . ', about ' . round((float) $m['q_moy']) . ' questions'], $modes)); ?></section>
</div>
<section class="box"><div class="box-h"><h2>Patterns recognised</h2><a class="do" href="<?= ad_url('admin_so_patterns') ?>">Manage patterns</a></div>
  <?php ad_bars(array_map(static fn($p) => $low((int) $p['n']) ? [$p['nom'], null] : [$p['nom'], (int) $p['n']], $patterns)); ?></section>
<section class="box"><h2>Answers to each question</h2>
  <?php if (!$dist): ?><p class="hint">No answer saved yet.</p><?php endif; ?>
  <?php foreach ($dist as $d): ?><details class="dq"><summary><span><?= e($d['texte']) ?></span><small><?= so_cat($d['categorie']) ?>, <?= (int) $d['total'] ?> <?= (int) $d['total'] === 1 ? 'answer' : 'answers' ?></small></summary>
    <?php if ($low((int) $d['total'])): ?><p class="hint">Too few answers to show the detail.</p><?php else: ad_bars(array_map(static fn($r) => [$r['reponse_label'], (int) $r['n'], (int) $r['n'] . ' (' . round($r['n'] / $d['total'] * 100) . '%)'], $d['rep'])); endif; ?></details><?php endforeach; ?>
</section>
<?php ad_close(); ?>
