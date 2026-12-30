<?php
// Page "Mon résultat" of Smart Orientation (user space)
$pageTitle = 'My result';
$soTab = 'resultat';

$pct = $a->getPourcentage();
// dimensions, the highest first
$dims = $a->getDimensionPercents();
arsort($dims);

// the main recommendation (the first one that is not an alternative)
$main = [];
foreach ($recos as $r) {
    if (!$r['est_alternative']) {
        $main[] = $r;
        break;
    }
}

// names of the signals
$sigLbl = [
    'amelioration' => 'Improvement',
    'stabilite' => 'Stability',
    'preoccupant' => 'A change worth watching closely',
    'donnees_insuffisantes' => 'Not enough data',
];

// names of the answers given to a recommendation
$feedbackNames = ['utile' => 'useful', 'pas_pour_moi' => 'not for me', 'deja_fait' => 'already done'];

// the last assessment of the user
$latest = null;
foreach ($all as $x) {
    $latest = $x;
}

// changes since the previous assessment (5 points or more)
$worse = [];
$better = [];
if ($cmp) {
    foreach ($cmp['dimensions'] as $d => $v) {
        if ($v['delta'] !== null && $v['delta'] >= 5) {
            $worse[$d] = $v;
        }
        if ($v['delta'] !== null && $v['delta'] <= -5) {
            $better[$d] = $v;
        }
    }
}
?>
<?php include __DIR__ . '/_page_top.php'; ?>
<section class="so-result-head lvl-<?= e($a->getNiveau()) ?>">
  <?php $compassOf = $a; include __DIR__ . '/_compass.php'; ?>
  <div>
    <p class="or-when"><?= so_cat($a->getCategorie()) ?>, <?= so_date($a->getCreatedAt(), true) ?>, <?= $a->getNbQuestions() ?> questions</p>
    <h1>Orientation level: <?= so_level($a->getNiveau()) ?></h1>
    <p class="or-score"><strong><?= so_pct($pct) ?></strong> overall score</p>
    <p class="so-lead"><?= e((string) $a->getRecommandation()) ?></p>
    <?php if ($cmp): ?><p>Compared with <?= so_date($prev->getCreatedAt()) ?>: <?= so_delta($cmp['global']) ?> <a href="index.php?action=so_compare&amp;a=<?= $prev->getId() ?>&amp;b=<?= $a->getId() ?>">Detailed comparison</a></p><?php endif; ?>
    <div class="so-row">
      <a class="btn btn-primary" href="index.php?action=so_pdf&amp;id=<?= $a->getId() ?>">Download the PDF report</a>
      <a class="or-link" href="index.php?action=so_edit&amp;id=<?= $a->getId() ?>">Edit my answers</a>
      <a class="or-link" href="index.php?action=so_intro">Take a new assessment</a>
    </div>
  </div>
</section>

<?php if (!$isLast && $latest): ?>
  <div class="so-callout"><div>You are viewing an older assessment (<?= so_date($a->getCreatedAt()) ?>).</div>
    <a class="btn btn-sm" href="index.php?action=so_result&amp;id=<?= $latest->getId() ?>">See my latest result</a></div>
<?php endif; ?>
<?php if ($a->getAlerte()): ?>
  <div class="so-alert-help" role="alert"><strong>You are not alone.</strong> If you are going through a hard time, you can talk to a health professional.
    In an emergency, call <a href="tel:190"><strong>190</strong></a> (SAMU). <a href="index.php?action=info&amp;page=medical-network">Discover the medical network</a></div>
<?php endif; ?>
<?php if ($signal && $signal['type_signal'] !== 'donnees_insuffisantes'): ?>
  <div class="so-signal sig-<?= e($signal['type_signal']) ?>"><strong><?= e(get_value($sigLbl, $signal['type_signal'])) ?></strong>
    <p><?= e($signal['explication']) ?></p><?php if ($signal['action_proposee']): ?><p class="or-hand"><?= e($signal['action_proposee']) ?></p><?php endif; ?></div>
<?php endif; ?>

<div class="so-cols or-book">
  <section class="or-page or-left">
    <h2>By category</h2>
    <?php foreach ($a->getCategoryPercents() as $c => $v): ?><?= so_bar(get_value(SO_CATEGORIES, $c, $c), $v, 'cat') ?><?php endforeach; ?>
    <h2 class="so-mt">Behavioural dimensions</h2>
    <?php foreach ($dims as $d => $v): ?><?= so_bar(get_value(SO_DIMENSIONS, $d, $d), $v) ?><?php endforeach; ?>
    <details class="or-why"><summary>More information</summary><p>Weighted score: each answer is worth value × coefficient. Percentage = points earned / possible points, counting only the questions actually asked.</p></details>
  </section>

  <section class="or-page or-right">
    <h2>Trends identified</h2>
    <?php if (!$patterns): ?><p>No particular trend stands out in your answers. That is a good basis for keeping your habits.</p><?php endif; ?>
    <?php foreach ($patterns as $p): ?>
      <article class="so-pattern">
        <header><strong><?= e($p['pattern_nom']) ?></strong><span class="so-match" title="Match level"><?= so_pct($p['score_correspondance']) ?></span></header>
        <p><?= e($p['description']) ?></p>
      </article>
    <?php endforeach; ?>
    <p class="so-muted">These trends summarise the answers of this assessment.</p>
  </section>
</div>

<section class="so-section or-next" id="recos">
  <div class="so-head-row"><h2>Recommendations for you</h2>
    <?php if ($isLast): ?><form method="post" action="index.php?action=so_recos_refresh" data-once><?= csrf_field() ?><button class="btn btn-sm" type="submit" data-busy="Calculating…">Refresh based on my feedback</button></form><?php endif; ?></div>
  <?php if (!$main): ?><p class="so-muted">No recommendation matches this result for now.</p><?php endif; ?>
  <div class="so-grid-2">
    <?php foreach ($main as $r):
      // link of the resource (only the links of the site are allowed)
      $href = so_safe_link($r['lien']); ?>
<article class="so-reco type-<?= e($r['type']) ?> <?php if ($r['feedback']) { echo 'has-fb'; } ?>">
  <?php if ($r['type'] !== 'reflexion'): ?><span class="so-tag"><?= e(get_value(SO_RECO_TYPES, $r['type'], $r['type'])) ?></span><?php endif; ?>
  <h3><?= e($r['titre']) ?></h3>
  <p><?= e($r['description']) ?></p>
  <p class="so-action"><strong>Try this:</strong> <?= e($r['action_concrete']) ?></p>
  <?php if ($r['raisons']): ?><details><summary>More information</summary><ul><?php foreach ($r['raisons'] as $why): ?><li><?= e($why) ?></li><?php endforeach; ?></ul></details><?php endif; ?>
  <div class="so-row">
    <?php if ($href): ?><a class="btn btn-sm" href="<?= $href ?>">Open the resource</a><?php endif; ?>
    <?php if ($r['feedback']): ?>
      <span class="so-fb">Your feedback: <strong><?= e($feedbackNames[$r['feedback']]) ?></strong></span>
    <?php else: ?>
      <form method="post" action="index.php?action=so_feedback" class="so-fb-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
        <button class="btn btn-sm btn-ghost" name="feedback" value="utile" title="This recommendation helps me">Useful</button>
        <button class="btn btn-sm btn-ghost" name="feedback" value="deja_fait">Already done</button>
        <button class="btn btn-sm btn-ghost" name="feedback" value="pas_pour_moi">Not for me</button></form>
    <?php endif; ?>
  </div>
</article>
<?php endforeach; ?>
  </div>
  <div class="or-doors">
    <a href="index.php?action=m3_index">
      <span class="or-door" data-d="recovery" aria-hidden="true"><img src="assets/world/door-recovery.webp" width="1000" height="1029" alt="" loading="lazy"><span><i></i><i></i></span></span>
      <span><strong>Start your journey</strong><small>You can move at your own pace, one small step at a time.</small></span></a>
    <a href="index.php?action=prendre_rdv">
      <span class="or-door" data-d="medical" aria-hidden="true"><img src="assets/world/door-medical.webp" width="1000" height="1029" alt="" loading="lazy"><span><i></i><i></i></span></span>
      <span><strong>Book an appointment</strong><small>Need to talk to someone? A professional can listen and help you find support.</small></span></a>
  </div>

</section>

<?php if ($cmp): ?>
<section class="so-card">
  <div class="so-head-row"><h2>Since your assessment of <?= so_date($prev->getCreatedAt()) ?></h2>
    <a href="index.php?action=so_compare&amp;a=<?= $prev->getId() ?>&amp;b=<?= $a->getId() ?>">Detailed comparison</a></div>
  <div class="so-dash">
    <div class="so-tile"><span>Overall score</span><strong><?= so_pct($prev->getPourcentage()) ?> → <?= so_pct($a->getPourcentage()) ?></strong><?= so_delta($cmp['global']) ?></div>
    <div class="so-tile"><span>Level</span><strong><?= so_level($cmp['niveau'][0]) ?> → <?= so_level($cmp['niveau'][1]) ?></strong></div>
    <div class="so-tile"><span>Changed answers</span><strong><?= count($cmp['changes']) ?></strong><small><?= (int) $cmp['jours'] ?> day(s) apart</small></div>
  </div>
  <div class="so-cols so-mt">
    <div><h3>What is improving</h3>
      <?php if (!$better && !$cmp['patterns']['disparus']): ?><p class="so-muted">No clear improvement over this period.</p><?php endif; ?>
      <ul><?php foreach ($better as $d => $v): ?><li><?= so_dim($d) ?> <?= so_delta($v['delta']) ?></li><?php endforeach; ?>
        <?php foreach ($cmp['patterns']['disparus'] as $p): ?><li>The trend “<?= e($p) ?>” no longer stands out</li><?php endforeach; ?></ul></div>
    <div><h3>To keep an eye on</h3>
      <?php if (!$worse && !$cmp['patterns']['nouveaux'] && !$cmp['persistants']): ?><p class="so-muted">Nothing in particular.</p><?php endif; ?>
      <ul><?php foreach ($worse as $d => $v): ?><li><?= so_dim($d) ?> <?= so_delta($v['delta']) ?></li><?php endforeach; ?>
        <?php foreach ($cmp['patterns']['nouveaux'] as $p): ?><li>New trend: “<?= e($p) ?>”</li><?php endforeach; ?>
        <?php foreach ($cmp['persistants'] as $d): ?><li>Ongoing difficulty: <?= so_dim($d) ?></li><?php endforeach; ?></ul></div>
  </div>
</section>
<?php endif; ?>

<section class="so-card" id="historique">
  <h2>My assessments</h2>
  <div class="so-table-wrap"><table class="so-table">
    <thead><tr><th>Date</th><th>Type</th><th>Score</th><th>Level</th><th>Questions</th><th></th></tr></thead>
    <tbody><?php foreach (array_reverse($all) as $x): ?>
      <tr<?php if ($x->getId() === $a->getId()) { echo ' class="on" aria-current="true"'; } ?>><td><?= so_date($x->getCreatedAt(), true) ?></td><td><?= so_cat($x->getCategorie()) ?></td><td><?= so_pct($x->getPourcentage()) ?></td><td><?= so_level($x->getNiveau()) ?></td><td><?= $x->getNbQuestions() ?></td>
        <td class="so-row"><a class="btn btn-sm" href="index.php?action=so_result&amp;id=<?= $x->getId() ?>">View</a><a class="btn btn-sm btn-ghost" href="index.php?action=so_pdf&amp;id=<?= $x->getId() ?>">PDF</a><a class="btn btn-sm btn-ghost" href="index.php?action=so_edit&amp;id=<?= $x->getId() ?>">Edit</a>
          <form method="post" action="index.php?action=so_delete" class="inline" data-confirm="Permanently delete this assessment and its answers?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $x->getId() ?>"><button class="btn btn-sm btn-ghost" aria-label="Delete">✕</button></form></td></tr>
    <?php endforeach; ?></tbody></table></div>
</section>

<details class="so-card so-answers">
  <summary>Review my answers (<?= count($a->getAnswers()) ?>)</summary>
  <ol><?php foreach ($a->getAnswers() as $ans): ?>
    <li><strong><?= e($ans['question_texte']) ?></strong><br><?= e($ans['reponse_label']) ?>
      <?php if ((float) $ans['coefficient'] > 0): ?><small class="so-muted"> · <?= e((string) (float) $ans['points']) ?> / <?= e((string) ($ans['valeur_max'] * (float) $ans['coefficient'])) ?> pt (coef. <?= e((string) (float) $ans['coefficient']) ?>)</small><?php else: ?><small class="so-muted"> · not scored</small><?php endif; ?>
      <?php if ($ans['raison_selection']): ?><br><small class="so-muted">↳ <?= e($ans['raison_selection']) ?></small><?php endif; ?></li>
  <?php endforeach; ?></ol>
</details>
<?php include __DIR__ . '/_page_bottom.php'; ?>
