<?php
// Page "Vue d'ensemble" of Smart Orientation (user space)
$pageTitle = 'Vue d\'ensemble';
$soTab = 'espace';

// names of the signals
$sigLbl = [
    'amelioration' => 'Amélioration',
    'stabilite' => 'Stabilité',
    'preoccupant' => 'Évolution à regarder de plus près',
    'donnees_insuffisantes' => 'Données insuffisantes',
];

// number of answers of the assessment in progress
$runCount = 0;
if ($run && isset($run['answers'])) {
    $runCount = count($run['answers']);
}
?>
<?php include __DIR__ . '/_page_top.php'; ?>
<header class="so-head-row">
  <div><span class="so-kicker">Vue d'ensemble</span>
    <h1>Bonjour <?= e((string) get_value($_SESSION, 'username')) ?>, voici où tu en es</h1></div>
  <div class="so-row">
    <a class="btn btn-primary" href="index.php?action=so_intro"><?php if ($last) { echo 'Refaire une évaluation'; } else { echo 'Commencer une évaluation'; } ?></a>
    <?php if ($last): ?><a class="btn btn-ghost" href="index.php?action=so_result_last">Mon résultat</a><?php endif; ?>
  </div>
</header>

<?php if ($run): ?>
  <div class="so-callout"><div>Tu as une évaluation en cours (<?= $runCount ?> réponse(s)).</div>
    <a class="btn btn-sm" href="index.php?action=so_quiz">Reprendre</a></div>
<?php endif; ?>

<?php if (!$last): ?>
  <div class="so-callout"><div><strong>Aucune évaluation pour l'instant.</strong> Quelques questions confidentielles suffisent pour obtenir un premier résultat indicatif.</div>
    <a class="btn btn-primary" href="index.php?action=so_intro">Commencer</a></div>
  <?php include __DIR__ . '/_evolution.php'; ?>
<?php else: ?>

<div class="so-dash">
  <a class="so-tile lvl-<?= e($last->getNiveau()) ?>" href="index.php?action=so_result_last"><span>Dernier score</span><strong><?= so_pct($last->getPourcentage()) ?></strong>
    <small><?= so_level($last->getNiveau()) ?> · <?= so_date($last->getCreatedAt()) ?></small></a>
  <div class="so-tile"><span>Évolution</span><strong><?php if ($delta === null) { echo '—'; } else { echo so_delta($delta); } ?></strong>
    <small><?php if ($prev) { echo 'depuis le ' . so_date($prev->getCreatedAt()); } else { echo 'première évaluation de ce type'; } ?></small></div>
  <div class="so-tile"><span>Évaluations réalisées</span><strong><?= count($all) ?></strong><small><?= so_cat($last->getCategorie()) ?> en dernier</small></div>
  <div class="so-tile"><span>Retours sur recommandations</span><strong><?= (int) $recoStats['retours'] ?> / <?= (int) $recoStats['total'] ?></strong>
    <small><?= (int) $recoStats['utiles'] ?> jugée(s) utile(s)</small></div>
</div>

<?php if ($signal && $signal['type_signal'] !== 'donnees_insuffisantes'): ?>
  <div class="so-signal sig-<?= e($signal['type_signal']) ?>"><strong><?= e(get_value($sigLbl, $signal['type_signal'])) ?></strong>
    <p><?= e($signal['explication']) ?></p><?php if ($signal['action_proposee']): ?><p class="so-muted">→ <?= e($signal['action_proposee']) ?></p><?php endif; ?></div>
<?php endif; ?>
<?php if ($last->getAlerte()): ?>
  <div class="so-alert-help" role="alert"><strong>Tu n'es pas seul·e.</strong> En cas d'urgence, appelle le <a href="tel:190"><strong>190</strong></a> (SAMU).
    <a href="index.php?action=info&amp;page=medical-network">Découvrir le réseau médical</a></div>
<?php endif; ?>

<div class="so-cols">
  <?php include __DIR__ . '/_evolution.php'; ?>

  <section class="so-card">
    <h2>Ce qui ressort de ma dernière évaluation</h2>
    <?php
    // categories, the highest first
    $cats = $last->getCategoryPercents();
    arsort($cats);
    foreach ($cats as $c => $v): ?><?= so_bar(get_value(SO_CATEGORIES, $c, $c), $v, 'cat') ?><?php endforeach; ?>
    <h3 class="so-mt">Tendances identifiées</h3>
    <?php if (!$patterns): ?><p class="so-muted">Aucune tendance particulière ne ressort de tes réponses.</p><?php endif; ?>
    <ul><?php foreach (array_slice($patterns, 0, 3) as $p): ?><li><strong><?= e($p['pattern_nom']) ?></strong> <small class="so-muted">(<?= so_pct($p['score_correspondance']) ?>)</small></li><?php endforeach; ?></ul>
  </section>
</div>

<section class="so-section">
  <div class="so-head-row"><h2>Recommandations à essayer</h2><a href="index.php?action=so_result_last#recos">Toutes mes recommandations →</a></div>
  <?php if (!$pending): ?><p class="so-muted">Tu as donné ton avis sur toutes tes recommandations prioritaires. Merci !</p><?php endif; ?>
  <div class="so-grid-3">
    <?php foreach ($pending as $r): ?>
      <article class="so-reco type-<?= e($r['type']) ?>"><?php if ($r['type'] !== 'reflexion'): ?><span class="so-tag"><?= e(get_value(SO_RECO_TYPES, $r['type'], $r['type'])) ?></span><?php endif; ?>
        <h3><?= e($r['titre']) ?></h3><p class="so-action"><strong>À essayer :</strong> <?= e($r['action_concrete']) ?></p></article>
    <?php endforeach; ?>
  </div>
</section>

<section class="so-card">
  <h2>Accès rapides</h2>
  <div class="so-row">
    <a class="btn" href="index.php?action=so_result_last">Voir mon résultat détaillé</a>
    <a class="btn" href="index.php?action=so_pdf&amp;id=<?= $last->getId() ?>">Télécharger mon rapport PDF</a>
    <?php if ($prev): ?><a class="btn" href="index.php?action=so_compare&amp;a=<?= $prev->getId() ?>&amp;b=<?= $last->getId() ?>">Comparer avec la précédente</a><?php endif; ?>
    <a class="btn btn-ghost" href="index.php?action=so_intro">Nouvelle évaluation</a>
  </div>
</section>
<?php endif; ?>
<?php include __DIR__ . '/_page_bottom.php'; ?>
