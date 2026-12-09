<?php
// Card "Mon évolution": the chart of the saved assessments of the user.
// Data: $evolution (from EvolutionTracker). The chart is drawn by js/orientation.js.
$evoEvals = $evolution['evals'];
$evoMode = $evolution['mode'];
$evoModes = (array) $evolution['modes'];

// number of assessments of the chosen type
$evoCount = 0;
if ($evoMode) {
    foreach ($evoEvals as $x) {
        if ($x['mode'] === $evoMode) {
            $evoCount++;
        }
    }
}
?>
<section class="so-card so-evo" id="evolution" data-evolution="<?= e(json_encode($evolution, JSON_UNESCAPED_UNICODE)) ?>">
  <header class="so-evo-head">
    <h2>Mon évolution</h2>
    <span class="so-evo-count" data-evo-summary><?php if ($evoMode) { echo so_cat($evoMode) . ' · ' . $evoCount . ' évaluation(s)'; } else { echo 'Aucune évaluation'; } ?></span>
  </header>

  <?php if ($evoEvals): ?>
  <div class="so-evo-controls">
    <?php if (count($evoModes) > 1): ?>
    <label class="so-evo-field"><span>Type d'évaluation</span>
      <select data-evo-mode><?php foreach ($evoModes as $m => $info): ?><option value="<?= e($m) ?>" <?php if ($m === $evoMode) { echo 'selected'; } ?>><?= e($info['label']) ?> (<?= (int) $info['n'] ?>)</option><?php endforeach; ?></select></label>
    <?php endif; ?>
    <label class="so-evo-field"><span>Indicateur suivi</span>
      <select data-evo-metric><?php foreach ($evolution['metrics'] as $k => $lbl): ?><option value="<?= e($k) ?>"><?= e($lbl) ?></option><?php endforeach; ?></select></label>
  </div>
  <?php if (count($evolution['metrics']) > 2): ?>
  <div class="so-evo-multi">
    <label class="so-evo-switch"><input type="checkbox" data-evo-multi-toggle> Comparer plusieurs indicateurs <small>(4 au maximum)</small></label>
    <fieldset class="so-evo-chips" data-evo-multi hidden><legend class="sr-only">Indicateurs à comparer</legend>
      <?php foreach ($evolution['metrics'] as $k => $lbl): ?><label class="so-evo-chip"><input type="checkbox" value="<?= e($k) ?>" data-evo-check><span><?= e($lbl) ?></span></label><?php endforeach; ?>
    </fieldset>
  </div>
  <?php endif; ?>
  <?php endif; ?>

  <figure class="so-evo-plot">
    <div class="so-legend" data-evo-legend></div>
    <div class="so-chart-box" data-evo-chart></div>
  </figure>
  <p class="so-evo-msg" data-evo-msg role="status" aria-live="polite" hidden></p>

  <?php if (!$evoEvals): ?>
    <div class="so-row"><a class="btn btn-primary" href="index.php?action=so_intro">Commencer le questionnaire</a></div>
  <?php endif; ?>
  <p class="so-evo-note">Chaque point correspond à une évaluation enregistrée. Un score plus élevé décrit davantage de difficultés dans tes réponses ; ce n'est jamais un diagnostic.</p>
</section>
