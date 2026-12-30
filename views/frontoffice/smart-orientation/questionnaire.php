<?php
// Page of the questionnaire: the chosen notebook, open under a lamp, one question at a time
$pageTitle = 'Assessment in progress';
$soScene = 'desk';
$aboutStep = !empty($aboutStep);

// number of the question shown
$questionNumber = $count;
if ($next) {
    $questionNumber = $count + 1;
}
?>
<?php include __DIR__ . '/_page_top.php'; ?>
<div class="or-book or-quiz" data-m="<?= e($run['mode']) ?>" style="--done:<?= (int) $progress ?>">
  <section class="or-page or-right">
    <p class="or-count"><?php if ($aboutStep) { echo 'First page: about you'; } elseif ($next) { echo 'Question ' . $questionNumber; } else { echo 'Last page'; } ?><span><?= (int) $progress ?>%<?php if ($next) { echo ' approx.'; } ?></span></p>
    <div class="or-line" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $progress ?>" aria-label="Progress"><i></i></div>

    <?php if ($aboutStep): ?>
      <form method="post" action="index.php?action=so_about" class="or-q or-about" data-quiz>
        <?= csrf_field() ?>
        <fieldset>
          <legend><h1>What is your sex?</h1></legend>
          <div class="or-opts or-two">
            <?php $i = 0; foreach (SO_SEXES as $code => $label): ?>
              <label class="or-opt"><input type="radio" name="sexe" value="<?= e($code) ?>" required <?php if ($i++ === 0) { echo 'data-first'; } ?>>
                <span><?= e($label) ?></span></label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <div class="or-age">
          <label for="so-age">How old are you?</label>
          <span><input type="number" id="so-age" name="age" min="<?= SO_AGE_MIN ?>" max="<?= SO_AGE_MAX ?>" step="1" inputmode="numeric" required> years</span>
        </div>
        <details class="or-why"><summary>Why these questions?</summary><p>Habits and risks differ with age and sex. These two answers help read your result in the right context. They are saved with your assessment, are never scored and stay private.</p></details>
        <div class="or-acts"><button class="btn btn-primary" type="submit">Next</button></div>
      </form>
    <?php elseif ($next): $q = $next['question']; ?>
      <form method="post" action="index.php?action=so_answer" class="or-q" data-quiz>
        <?= csrf_field() ?>
        <input type="hidden" name="question_id" value="<?= $q->getId() ?>">
        <fieldset>
          <legend><h1><?= e($q->getTexte()) ?></h1></legend>
          <?php if ($q->getAide()): ?><p class="or-help"><?= e($q->getAide()) ?></p><?php endif; ?>
          <div class="or-opts or-type-<?= e($q->getType()) ?>">
            <?php foreach ($q->getOptions() as $i => $o): ?>
              <label class="or-opt"><input type="radio" name="valeur" value="<?= (int) $o['valeur'] ?>" required <?php if ($i === 0) { echo 'data-first'; } ?>>
                <span><?= e($o['label']) ?></span></label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <details class="or-why"><summary>Why this question?</summary><p><?= e($next['raison']) ?></p></details>
        <div class="or-acts">
          <button class="btn btn-primary" type="submit">Next</button>
          <button class="or-link" type="submit" form="so-back">Previous</button>
        </div>
      </form>
      <form id="so-back" method="post" action="index.php?action=so_back"><?= csrf_field() ?></form>
    <?php else: ?>
      <div class="or-q or-end-page">
        <h1>All done, thank you.</h1>
        <p>You answered <strong><?= $count ?></strong> question(s). That is enough to point you somewhere useful; more questions would only repeat what you already said.</p>
        <form method="post" action="index.php?action=so_finish" data-once>
          <?= csrf_field() ?><input type="hidden" name="submit_token" value="<?= e($run['token']) ?>">
          <div class="or-acts"><button class="btn btn-primary btn-lg" type="submit" data-busy="Saving…">See my result</button>
            <?php if ($count > 0): ?><button class="or-link" type="submit" form="so-back">Change my last answer</button><?php endif; ?></div>
        </form>
        <form id="so-back" method="post" action="index.php?action=so_back"><?= csrf_field() ?></form>
      </div>
    <?php endif; ?>
  </section>

  <aside class="or-page or-left" aria-label="Your path">
    <h2>Your path</h2>
    <ol>
      <?php foreach ($status as $c => $s): ?>
        <li><strong><?= so_cat($c) ?></strong>
          <span class="or-tally" aria-hidden="true"><?php for ($t = 1; $t <= (int) $s['n']; $t++) { echo $t % 5 === 0 ? '<i class="x"></i>' : '<i></i>'; } ?></span>
          <small><?= $s['n'] ?> answer(s)<?php if ($s['approfondie']) { echo ', in depth'; } elseif ($s['n']) { echo ', first look'; } ?></small></li>
      <?php endforeach; ?>
    </ol>
    <p>The questions adapt to you: they only go deeper where your answers call for it, and stop as soon as there is enough (<?= (int) $max ?> at most).</p>
    <p class="or-hand">Your answers stay private and are only saved at the end.</p>
  </aside>
  <div class="or-leaf" aria-hidden="true"><i></i><i></i></div>
  <img class="or-cup" src="assets/orient/cup.webp" width="380" height="380" alt="">
</div>
<form method="post" action="index.php?action=so_cancel" class="or-stop" data-confirm="Abandon the assessment? Nothing will be saved."><?= csrf_field() ?>
  <button class="or-link" type="submit">Stop without saving</button></form>
<?php include __DIR__ . '/_page_bottom.php'; ?>
