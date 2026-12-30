<?php
// Page "Vue d'ensemble" of Smart Orientation (user space)
$pageTitle = 'Overview';
$soTab = 'espace';

// names of the signals
$sigLbl = [
    'amelioration' => 'Improvement',
    'stabilite' => 'Stability',
    'preoccupant' => 'A change worth watching closely',
    'donnees_insuffisantes' => 'Not enough data',
];

// number of answers of the assessment in progress
$runCount = 0;
if ($run && isset($run['answers'])) {
    $runCount = count($run['answers']);
}
?>
<?php include __DIR__ . '/_page_top.php'; ?>
<header class="so-head-row">
  <div>
    <h1>Hello <?= e((string) get_value($_SESSION, 'username')) ?>, here is where you stand</h1></div>
  <div class="so-row">
    <?php if ($last): ?>
      <a class="btn btn-primary" href="index.php?action=so_intro">Take a new assessment</a>
      <a class="or-link" href="index.php?action=so_result_last">My result</a>
    <?php endif; ?>
  </div>
</header>

<?php if ($run): ?>
  <div class="so-callout"><div>You have an assessment in progress (<?= $runCount ?> answer(s)).</div>
    <a class="btn btn-sm" href="index.php?action=so_quiz">Resume</a></div>
<?php endif; ?>

<?php if (!$last): ?>
  <div class="so-callout"><div><strong>No assessments yet.</strong> A few confidential questions are enough to get a first indicative result.</div>
    <a class="btn btn-primary" href="index.php?action=so_intro">Start</a></div>
  <?php include __DIR__ . '/_evolution.php'; ?>
<?php else: ?>

<div class="or-stand">
<a class="or-mini" href="index.php?action=so_result_last" aria-label="My result"><?php $compassOf = $last; include __DIR__ . '/_compass.php'; ?></a>
<div class="so-dash">
  <a class="so-tile lvl-<?= e($last->getNiveau()) ?>" href="index.php?action=so_result_last"><span>Latest score</span><strong><?= so_pct($last->getPourcentage()) ?></strong>
    <small><?= so_level($last->getNiveau()) ?> <?= so_date($last->getCreatedAt()) ?></small></a>
  <div class="so-tile"><span>Change</span><strong><?php if ($delta === null) { echo '—'; } else { echo so_delta($delta); } ?></strong>
    <small><?php if ($prev) { echo 'since ' . so_date($prev->getCreatedAt()); } else { echo 'first assessment of this type'; } ?></small></div>
  <div class="so-tile"><span>Assessments completed</span><strong><?= count($all) ?></strong><small><?= so_cat($last->getCategorie()) ?> most recently</small></div>
  <div class="so-tile"><span>Feedback on recommendations</span><strong><?= (int) $recoStats['retours'] ?> / <?= (int) $recoStats['total'] ?></strong>
    <small><?= (int) $recoStats['utiles'] ?> found useful</small></div>
</div>
</div>

<?php if ($signal && $signal['type_signal'] !== 'donnees_insuffisantes'): ?>
  <div class="so-signal sig-<?= e($signal['type_signal']) ?>"><strong><?= e(get_value($sigLbl, $signal['type_signal'])) ?></strong>
    <p><?= e($signal['explication']) ?></p><?php if ($signal['action_proposee']): ?><p class="or-hand"><?= e($signal['action_proposee']) ?></p><?php endif; ?></div>
<?php endif; ?>
<?php if ($last->getAlerte()): ?>
  <div class="so-alert-help" role="alert"><strong>You are not alone.</strong> In an emergency, call <a href="tel:190"><strong>190</strong></a> (SAMU).
    <a href="index.php?action=info&amp;page=medical-network">Discover the medical network</a></div>
<?php endif; ?>

<div class="so-cols or-book">
  <div class="or-page or-left"><?php include __DIR__ . '/_evolution.php'; ?></div>

  <section class="or-page or-right">
    <h2>What stands out in my latest assessment</h2>
    <?php
    // categories, the highest first
    $cats = $last->getCategoryPercents();
    arsort($cats);
    foreach ($cats as $c => $v): ?><?= so_bar(get_value(SO_CATEGORIES, $c, $c), $v, 'cat') ?><?php endforeach; ?>
    <h3 class="so-mt">Trends identified</h3>
    <?php if (!$patterns): ?><p class="so-muted">No particular trend stands out in your answers.</p><?php endif; ?>
    <ul><?php foreach (array_slice($patterns, 0, 3) as $p): ?><li><strong><?= e($p['pattern_nom']) ?></strong> <small class="so-muted">(<?= so_pct($p['score_correspondance']) ?>)</small></li><?php endforeach; ?></ul>
  </section>
</div>

<section class="so-section">
  <div class="so-head-row"><h2>Recommendations to try</h2><a href="index.php?action=so_result_last#recos">All my recommendations</a></div>
  <?php if (!$pending): ?><p class="so-muted">You have given feedback on all your priority recommendations. Thank you!</p><?php endif; ?>
  <div class="so-grid-3">
    <?php foreach ($pending as $r): ?>
      <article class="so-reco type-<?= e($r['type']) ?>"><?php if ($r['type'] !== 'reflexion'): ?><span class="so-tag"><?= e(get_value(SO_RECO_TYPES, $r['type'], $r['type'])) ?></span><?php endif; ?>
        <h3><?= e($r['titre']) ?></h3><p class="so-action"><strong>Try this:</strong> <?= e($r['action_concrete']) ?></p></article>
    <?php endforeach; ?>
  </div>
</section>

<section class="so-card">
  <h2>Quick links</h2>
  <div class="so-row">
    <a class="btn btn-primary" href="index.php?action=so_result_last">See my detailed result</a>
    <a class="btn" href="index.php?action=so_pdf&amp;id=<?= $last->getId() ?>">Download my PDF report</a>
    <?php if ($prev): ?><a class="btn" href="index.php?action=so_compare&amp;a=<?= $prev->getId() ?>&amp;b=<?= $last->getId() ?>">Compare with the previous one</a><?php endif; ?>
    <a class="btn btn-ghost" href="index.php?action=so_intro">New assessment</a>
  </div>
</section>
<?php endif; ?>
<?php include __DIR__ . '/_page_bottom.php'; ?>
