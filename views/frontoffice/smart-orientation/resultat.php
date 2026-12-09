<?php
// Page "Mon résultat" of Smart Orientation (user space)
$pageTitle = 'Mon résultat';
$soTab = 'resultat';

$pct = $a->getPourcentage();
// length of the circle of the score
$circ = 2 * M_PI * 52;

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
    'amelioration' => 'Amélioration',
    'stabilite' => 'Stabilité',
    'preoccupant' => 'Évolution à regarder de plus près',
    'donnees_insuffisantes' => 'Données insuffisantes',
];

// names of the answers given to a recommendation
$feedbackNames = ['utile' => 'utile', 'pas_pour_moi' => 'pas pour moi', 'deja_fait' => 'déjà fait'];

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
<?php if (!$isLast && $latest): ?>
  <div class="so-callout"><div>Tu consultes une évaluation plus ancienne (<?= so_date($a->getCreatedAt()) ?>).</div>
    <a class="btn btn-sm" href="index.php?action=so_result&amp;id=<?= $latest->getId() ?>">Voir mon dernier résultat</a></div>
<?php endif; ?>

<section class="so-result-head lvl-<?= e($a->getNiveau()) ?>">
  <svg class="so-ring" viewBox="0 0 120 120" role="img" aria-label="Score global <?= so_pct($pct) ?>">
    <circle cx="60" cy="60" r="52" class="track"/><?php if ($pct > 0): ?><circle cx="60" cy="60" r="52" class="val" stroke-dasharray="<?= round($circ * $pct / 100, 1) ?> <?= round($circ, 1) ?>"/><?php endif; ?>
    <text x="60" y="58" text-anchor="middle" class="big"><?= e(so_number($pct)) ?>%</text>
    <text x="60" y="78" text-anchor="middle" class="small">score global</text>
  </svg>
  <div>
    <span class="so-kicker"><?= so_cat($a->getCategorie()) ?> · <?= so_date($a->getCreatedAt(), true) ?> · <?= $a->getNbQuestions() ?> questions</span>
    <h1>Niveau d'orientation : <?= so_level($a->getNiveau()) ?></h1>
    <p class="so-lead"><?= e((string) $a->getRecommandation()) ?></p>
    <?php if ($cmp): ?><p>Par rapport au <?= so_date($prev->getCreatedAt()) ?> : <?= so_delta($cmp['global']) ?> <a href="index.php?action=so_compare&amp;a=<?= $prev->getId() ?>&amp;b=<?= $a->getId() ?>">Comparaison détaillée</a></p><?php endif; ?>
    <div class="so-row">
      <a class="btn btn-primary" href="index.php?action=so_pdf&amp;id=<?= $a->getId() ?>">Télécharger le rapport PDF</a>
      <a class="btn btn-ghost" href="index.php?action=so_edit&amp;id=<?= $a->getId() ?>">Modifier mes réponses</a>
      <a class="btn btn-ghost" href="index.php?action=so_intro">Refaire une évaluation</a>
    </div>
  </div>
</section>

<?php if ($a->getAlerte()): ?>
  <div class="so-alert-help" role="alert"><strong>Tu n'es pas seul·e.</strong> Si tu traverses un moment difficile, tu peux en parler à un professionnel de santé.
    En cas d'urgence, appelle le <a href="tel:190"><strong>190</strong></a> (SAMU). <a href="index.php?action=info&amp;page=medical-network">Découvrir le réseau médical</a></div>
<?php endif; ?>
<?php if ($signal && $signal['type_signal'] !== 'donnees_insuffisantes'): ?>
  <div class="so-signal sig-<?= e($signal['type_signal']) ?>"><strong><?= e(get_value($sigLbl, $signal['type_signal'])) ?></strong>
    <p><?= e($signal['explication']) ?></p><?php if ($signal['action_proposee']): ?><p class="so-muted">→ <?= e($signal['action_proposee']) ?></p><?php endif; ?></div>
<?php endif; ?>

<div class="so-cols">
  <section class="so-card">
    <h2>Par catégorie</h2>
    <?php foreach ($a->getCategoryPercents() as $c => $v): ?><?= so_bar(get_value(SO_CATEGORIES, $c, $c), $v, 'cat') ?><?php endforeach; ?>
    <h2 class="so-mt">Dimensions comportementales</h2>
    <?php foreach ($dims as $d => $v): ?><?= so_bar(get_value(SO_DIMENSIONS, $d, $d), $v) ?><?php endforeach; ?>
    <p class="so-muted">Score pondéré : chaque réponse vaut valeur × coefficient. Pourcentage = points obtenus / points possibles, sur les seules questions réellement posées.</p>
  </section>

  <section class="so-card">
    <h2>Tendances identifiées</h2>
    <?php if (!$patterns): ?><p>Aucune tendance particulière ne ressort de tes réponses. C'est une bonne base pour garder tes habitudes.</p><?php endif; ?>
    <?php foreach ($patterns as $p): ?>
      <article class="so-pattern">
        <header><strong><?= e($p['pattern_nom']) ?></strong><span class="so-match" title="Niveau de correspondance"><?= so_pct($p['score_correspondance']) ?></span></header>
        <p><?= e($p['description']) ?></p>
        <details class="so-pattern-more"><summary>Pour plus d’informations</summary><p><?= e($p['explication']) ?></p><?php if ($p['conseil']): ?><p class="so-tip">💡 <?= e($p['conseil']) ?></p><?php endif; ?></details>
      </article>
    <?php endforeach; ?>
    <p class="so-muted">Ces tendances résument les réponses de cette évaluation.</p>
  </section>
</div>

<section class="so-section" id="recos">
  <div class="so-head-row"><h2>Recommandations pour toi</h2>
    <?php if ($isLast): ?><form method="post" action="index.php?action=so_recos_refresh" data-once><?= csrf_field() ?><button class="btn btn-sm" type="submit" data-busy="Calcul…">Actualiser selon mes retours</button></form><?php endif; ?></div>
  <?php if (!$main): ?><p class="so-muted">Aucune recommandation ne correspond à ce résultat pour le moment.</p><?php endif; ?>
  <div class="so-grid-2">
    <?php foreach ($main as $r):
      // link of the resource (only the links of the site are allowed)
      $href = so_safe_link($r['lien']); ?>
<article class="so-reco type-<?= e($r['type']) ?> <?php if ($r['feedback']) { echo 'has-fb'; } ?>">
  <?php if ($r['type'] !== 'reflexion'): ?><span class="so-tag"><?= e(get_value(SO_RECO_TYPES, $r['type'], $r['type'])) ?></span><?php endif; ?>
  <h3><?= e($r['titre']) ?></h3>
  <p><?= e($r['description']) ?></p>
  <p class="so-action"><strong>À essayer :</strong> <?= e($r['action_concrete']) ?></p>
  <?php if ($r['raisons']): ?><details><summary>Pour plus d’informations</summary><ul><?php foreach ($r['raisons'] as $why): ?><li><?= e($why) ?></li><?php endforeach; ?></ul></details><?php endif; ?>
  <div class="so-row">
    <?php if ($href): ?><a class="btn btn-sm" href="<?= $href ?>">Ouvrir la ressource</a><?php endif; ?>
    <?php if ($r['feedback']): ?>
      <span class="so-fb">Ton retour : <strong><?= e($feedbackNames[$r['feedback']]) ?></strong></span>
    <?php else: ?>
      <form method="post" action="index.php?action=so_feedback" class="so-fb-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
        <button class="btn btn-sm btn-ghost" name="feedback" value="utile" title="Cette recommandation m'aide">👍 Utile</button>
        <button class="btn btn-sm btn-ghost" name="feedback" value="deja_fait">Déjà fait</button>
        <button class="btn btn-sm btn-ghost" name="feedback" value="pas_pour_moi">Pas pour moi</button></form>
    <?php endif; ?>
  </div>
</article>
<?php endforeach; ?>
  </div>
  <div class="so-reco-continue">
    <p class="so-muted">Tu peux avancer à ton rythme, une petite étape à la fois.</p>
    <a class="btn btn-primary" href="index.php?action=m3_index">Commencer votre parcours</a>
  </div>
  <div class="so-reco-continue">
    <p class="so-muted">Besoin d'en parler à quelqu'un ? Un professionnel peut t'écouter et t'aider à trouver de l'aide.</p>
    <a class="btn btn-primary" href="index.php?action=prendre_rdv">Prendre un rendez-vous</a>
  </div>


</section>

<?php if ($cmp): ?>
<section class="so-card">
  <div class="so-head-row"><h2>Depuis ton évaluation du <?= so_date($prev->getCreatedAt()) ?></h2>
    <a href="index.php?action=so_compare&amp;a=<?= $prev->getId() ?>&amp;b=<?= $a->getId() ?>">Comparaison détaillée →</a></div>
  <div class="so-dash">
    <div class="so-tile"><span>Score global</span><strong><?= so_pct($prev->getPourcentage()) ?> → <?= so_pct($a->getPourcentage()) ?></strong><?= so_delta($cmp['global']) ?></div>
    <div class="so-tile"><span>Niveau</span><strong><?= so_level($cmp['niveau'][0]) ?> → <?= so_level($cmp['niveau'][1]) ?></strong></div>
    <div class="so-tile"><span>Réponses modifiées</span><strong><?= count($cmp['changes']) ?></strong><small><?= (int) $cmp['jours'] ?> jour(s) d'écart</small></div>
  </div>
  <div class="so-cols so-mt">
    <div><h3>Ce qui s'améliore</h3>
      <?php if (!$better && !$cmp['patterns']['disparus']): ?><p class="so-muted">Pas d'amélioration nette sur cette période.</p><?php endif; ?>
      <ul><?php foreach ($better as $d => $v): ?><li><?= so_dim($d) ?> <?= so_delta($v['delta']) ?></li><?php endforeach; ?>
        <?php foreach ($cmp['patterns']['disparus'] as $p): ?><li>La tendance « <?= e($p) ?> » ne ressort plus</li><?php endforeach; ?></ul></div>
    <div><h3>À surveiller</h3>
      <?php if (!$worse && !$cmp['patterns']['nouveaux'] && !$cmp['persistants']): ?><p class="so-muted">Rien de particulier.</p><?php endif; ?>
      <ul><?php foreach ($worse as $d => $v): ?><li><?= so_dim($d) ?> <?= so_delta($v['delta']) ?></li><?php endforeach; ?>
        <?php foreach ($cmp['patterns']['nouveaux'] as $p): ?><li>Nouvelle tendance : « <?= e($p) ?> »</li><?php endforeach; ?>
        <?php foreach ($cmp['persistants'] as $d): ?><li>Difficulté persistante : <?= so_dim($d) ?></li><?php endforeach; ?></ul></div>
  </div>
</section>
<?php endif; ?>

<section class="so-card" id="historique">
  <h2>Mes évaluations</h2>
  <div class="so-table-wrap"><table class="so-table">
    <thead><tr><th>Date</th><th>Type</th><th>Score</th><th>Niveau</th><th>Questions</th><th></th></tr></thead>
    <tbody><?php foreach (array_reverse($all) as $x): ?>
      <tr<?php if ($x->getId() === $a->getId()) { echo ' class="on" aria-current="true"'; } ?>><td><?= so_date($x->getCreatedAt(), true) ?></td><td><?= so_cat($x->getCategorie()) ?></td><td><?= so_pct($x->getPourcentage()) ?></td><td><?= so_level($x->getNiveau()) ?></td><td><?= $x->getNbQuestions() ?></td>
        <td class="so-row"><a class="btn btn-sm" href="index.php?action=so_result&amp;id=<?= $x->getId() ?>">Voir</a><a class="btn btn-sm btn-ghost" href="index.php?action=so_pdf&amp;id=<?= $x->getId() ?>">PDF</a><a class="btn btn-sm btn-ghost" href="index.php?action=so_edit&amp;id=<?= $x->getId() ?>">Modifier</a>
          <form method="post" action="index.php?action=so_delete" class="inline" data-confirm="Supprimer définitivement cette évaluation et ses réponses ?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $x->getId() ?>"><button class="btn btn-sm btn-ghost" aria-label="Supprimer">✕</button></form></td></tr>
    <?php endforeach; ?></tbody></table></div>
</section>

<details class="so-card so-answers">
  <summary>Revoir mes réponses (<?= count($a->getAnswers()) ?>)</summary>
  <ol><?php foreach ($a->getAnswers() as $ans): ?>
    <li><strong><?= e($ans['question_texte']) ?></strong><br><?= e($ans['reponse_label']) ?>
      <?php if ((float) $ans['coefficient'] > 0): ?><small class="so-muted"> · <?= e((string) (float) $ans['points']) ?> / <?= e((string) ($ans['valeur_max'] * (float) $ans['coefficient'])) ?> pt (coef. <?= e((string) (float) $ans['coefficient']) ?>)</small><?php else: ?><small class="so-muted"> · non notée</small><?php endif; ?>
      <?php if ($ans['raison_selection']): ?><br><small class="so-muted">↳ <?= e($ans['raison_selection']) ?></small><?php endif; ?></li>
  <?php endforeach; ?></ol>
</details>
<?php include __DIR__ . '/_page_bottom.php'; ?>
