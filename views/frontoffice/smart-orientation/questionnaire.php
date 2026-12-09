<?php
// Page of the questionnaire: one question at a time
$pageTitle = 'Évaluation en cours';

// number of the question shown
$questionNumber = $count;
if ($next) {
    $questionNumber = $count + 1;
}
?>
<?php include __DIR__ . '/_page_top.php'; ?>
<div class="so-quiz">
  <section class="so-quiz-main">
    <div class="so-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $progress ?>" aria-label="Progression">
      <i style="width:<?= (int) $progress ?>%"></i></div>
    <p class="so-muted"><?= so_cat($run['mode']) ?> · question <?= $questionNumber ?><?php if ($next) { echo ' · ' . (int) $progress . ' % environ'; } ?></p>

    <?php if ($next): $q = $next['question']; ?>
      <form method="post" action="index.php?action=so_answer" class="so-question" data-quiz>
        <?= csrf_field() ?>
        <input type="hidden" name="question_id" value="<?= $q->getId() ?>">
        <fieldset>
          <legend><h1><?= e($q->getTexte()) ?></h1></legend>
          <?php if ($q->getAide()): ?><p class="so-muted"><?= e($q->getAide()) ?></p><?php endif; ?>
          <div class="so-options so-type-<?= e($q->getType()) ?>">
            <?php foreach ($q->getOptions() as $i => $o): ?>
              <label class="so-option"><input type="radio" name="valeur" value="<?= (int) $o['valeur'] ?>" required <?php if ($i === 0) { echo 'data-first'; } ?>>
                <span><?= e($o['label']) ?></span></label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <details class="so-why"><summary>Pourquoi cette question ?</summary><p><?= e($next['raison']) ?></p></details>
        <div class="so-row">
          <button class="btn btn-primary" type="submit">Suivant <span class="arr">→</span></button>
          <?php if ($count > 0): ?><button class="btn btn-ghost" type="submit" form="so-back">← Précédent</button><?php endif; ?>
        </div>
      </form>
      <form id="so-back" method="post" action="index.php?action=so_back"><?= csrf_field() ?></form>
    <?php else: ?>
      <div class="so-question so-done">
        <h1>C'est terminé, merci.</h1>
        <p>Tu as répondu à <strong><?= $count ?></strong> question(s). Le moteur a assez d'informations : les questions restantes auraient été inutiles ou répétitives.</p>
        <form method="post" action="index.php?action=so_finish" data-once>
          <?= csrf_field() ?><input type="hidden" name="submit_token" value="<?= e($run['token']) ?>">
          <div class="so-row"><button class="btn btn-primary btn-lg" type="submit" data-busy="Enregistrement…">Voir mon résultat</button>
            <?php if ($count > 0): ?><button class="btn btn-ghost" type="submit" form="so-back">← Modifier ma dernière réponse</button><?php endif; ?></div>
        </form>
        <form id="so-back" method="post" action="index.php?action=so_back"><?= csrf_field() ?></form>
      </div>
    <?php endif; ?>
    <form method="post" action="index.php?action=so_cancel" class="so-cancel" data-confirm="Abandonner l'évaluation ? Rien ne sera enregistré."><?= csrf_field() ?>
      <button class="link-btn" type="submit">Abandonner sans enregistrer</button></form>
  </section>

  <aside class="so-quiz-side" aria-label="Ton chemin">
    <h2>Ton chemin</h2>
    <ol class="so-path">
      <?php foreach ($status as $c => $s): ?>
        <li class="<?php if ($s['n']) { echo 'seen'; } ?>"><strong><?= so_cat($c) ?></strong>
          <span><?= $s['n'] ?> réponse(s)<?php if ($s['approfondie']) { echo ' · <em>approfondie</em>'; } elseif ($s['n']) { echo ' · dépistage'; } ?></span></li>
      <?php endforeach; ?>
    </ol>
    <p class="so-muted">Le moteur adapte les questions : il approfondit seulement les thèmes où tes réponses l'indiquent, et s'arrête dès qu'il en sait assez (maximum <?= (int) $max ?> questions).</p>
    <p class="so-muted">Tes réponses restent privées et ne sont enregistrées qu'à la fin.</p>
  </aside>
</div>
<?php include __DIR__ . '/_page_bottom.php'; ?>
