<?php
// Page to change the answers of an assessment (user space)
$pageTitle = 'Modifier mes réponses';
$soTab = 'resultat';

// answers sent in the form and errors (empty the first time)
if (!isset($posted)) {
    $posted = [];
}
if (!isset($errors)) {
    $errors = [];
}
?>
<?php include __DIR__ . '/_page_top.php'; ?>
<header class="so-head-row"><div><span class="so-kicker">Modifier une évaluation</span>
  <h1>Modifier mes réponses</h1>
  <p class="so-muted">Évaluation du <?= so_date($a->getCreatedAt(), true) ?> · <?= so_cat($a->getCategorie()) ?> · résultat actuel <?= so_pct($a->getPourcentage()) ?> (<?= so_level($a->getNiveau()) ?>)</p></div>
  <a class="btn btn-ghost" href="index.php?action=so_result&amp;id=<?= $a->getId() ?>">Annuler</a></header>

<?php if ($errors): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<p class="so-muted">Change la réponse des questions de ton choix. Les questions restent les mêmes ; ton score, ton niveau, tes tendances et tes recommandations seront recalculés. Les retours donnés sur les anciennes recommandations de cette évaluation seront remplacés.</p>

<form method="post" action="index.php?action=so_update" class="so-edit-form" data-answers-form novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $a->getId() ?>">
  <?php foreach ($a->getAnswers() as $i => $ans):
    $qid = (int) $ans['question_id'];
    // chosen answer: the one sent in the form (after an error), or the saved one
    $current = (string) get_value($posted, $qid, $ans['valeur']);
    // the answers as they were when the user did the assessment
    $options = json_decode((string) $ans['options_snapshot'], true);
    if (!$options) {
        $options = [];
    } ?>
    <fieldset class="so-card so-edit-q" data-required>
      <legend><span class="so-tag"><?= $i + 1 ?></span> <?= e($ans['question_texte']) ?></legend>
      <?php foreach ($options as $o):
        $val = (string) (int) $o['valeur'];
        $fid = 'q' . $qid . '_' . $val; ?>
        <label class="so-edit-opt" for="<?= e($fid) ?>"><input type="radio" id="<?= e($fid) ?>" name="answers[<?= $qid ?>]" value="<?= e($val) ?>" <?php if ($current === $val) { echo 'checked'; } ?>> <?= e($o['label']) ?></label>
      <?php endforeach; ?>
      <small class="so-field-error" aria-live="polite"></small>
    </fieldset>
  <?php endforeach; ?>
  <div class="so-row"><button class="btn btn-primary" type="submit">Enregistrer les modifications</button>
    <a class="btn btn-ghost" href="index.php?action=so_result&amp;id=<?= $a->getId() ?>">Annuler</a></div>
</form>
<?php include __DIR__ . '/_page_bottom.php'; ?>
