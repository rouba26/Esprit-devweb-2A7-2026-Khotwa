<?php
// Page to change the answers of an assessment (user space)
$pageTitle = 'Edit my answers';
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
<header class="so-head-row"><div>
  <h1>Edit my answers</h1>
  <p class="so-muted">Assessment of <?= so_date($a->getCreatedAt(), true) ?> · <?= so_cat($a->getCategorie()) ?> · current result <?= so_pct($a->getPourcentage()) ?> (<?= so_level($a->getNiveau()) ?>)</p></div>
  <a class="btn btn-ghost" href="index.php?action=so_result&amp;id=<?= $a->getId() ?>">Cancel</a></header>

<?php if ($errors): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<p class="so-muted">Change your answer to any question you like. The questions stay the same; your score, level, trends and recommendations will be recalculated. Feedback you gave on this assessment's previous recommendations will be replaced.</p>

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
    <fieldset class="so-edit-q" data-required>
      <legend><span class="so-tag"><?= $i + 1 ?></span> <?= e($ans['question_texte']) ?></legend>
      <?php foreach ($options as $o):
        $val = (string) (int) $o['valeur'];
        $fid = 'q' . $qid . '_' . $val; ?>
        <label class="so-edit-opt" for="<?= e($fid) ?>"><input type="radio" id="<?= e($fid) ?>" name="answers[<?= $qid ?>]" value="<?= e($val) ?>" <?php if ($current === $val) { echo 'checked'; } ?>> <?= e($o['label']) ?></label>
      <?php endforeach; ?>
      <small class="so-field-error" aria-live="polite"></small>
    </fieldset>
  <?php endforeach; ?>
  <div class="so-row or-save"><button class="btn btn-primary" type="submit">Save changes</button>
    <a class="btn btn-ghost" href="index.php?action=so_result&amp;id=<?= $a->getId() ?>">Cancel</a></div>
</form>
<?php include __DIR__ . '/_page_bottom.php'; ?>
