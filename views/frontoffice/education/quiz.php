<?php
$pageTitle = 'Quiz, ' . $quiz['lesson_title'];
$eduTab = 'academy';
require __DIR__ . '/_top.php';
$total = count($questions);
?>
<a class="or-link" href="index.php?action=lesson&amp;id=<?= (int) $quiz['lesson_id'] ?>">Back to the lesson</a>
<section class="edu-quiz">
  <header class="edu-quiz-head">
    <h1><?= e($quiz['titre']) ?></h1>
    <p class="mn-lead">One answer per question. You'll see the corrections right after.</p>
    <div class="edu-quiz-progress" aria-hidden="true"><i data-quiz-bar></i></div>
    <p class="edu-muted" data-quiz-count data-total="<?= $total ?>">0 of <?= $total ?> answered</p>
  </header>
  <?php render_errors($errors); ?>
  <form method="post" class="edu-quiz-form" data-quiz>
    <?= csrf_field() ?>
    <?php foreach ($questions as $i => $q): ?>
      <fieldset class="edu-q">
        <legend><?= e($q['texte']) ?></legend>
        <div class="edu-options">
          <?php foreach ($q['options'] as $j => $option): ?>
            <label class="edu-option"><input type="radio" name="answer[<?= (int) $i ?>]" value="<?= (int) $j ?>" required><span><?= e($option) ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
    <?php endforeach; ?>
    <button class="btn btn-primary" type="submit">Check my answers</button>
  </form>
</section>
<?php require __DIR__ . '/_bottom.php'; ?>
