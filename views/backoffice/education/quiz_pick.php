<?php /* First step of a new quiz. Attend : $lessons without a quiz */
ad_open('Add a quiz or a game', '', [], ['Quizzes and games', ad_url('admin_quizzes')]); ?>
<div class="box fm"><?php if (!$lessons): ad_empty('Every lesson already has one', 'Edit an existing quiz, or add a lesson first.', ad_url('admin_lesson_form'), 'Add a lesson'); else: ?>
  <form method="get" action="index.php"><input type="hidden" name="action" value="admin_quiz_form"><div><label for="lesson_id">For which lesson?</label><select id="lesson_id" name="lesson_id" required><option value="">Choose</option><?php foreach ($lessons as $l): ?><option value="<?= (int) $l['id'] ?>"><?= e($l['titre']) ?></option><?php endforeach; ?></select></div>
    <div class="fm-end"><button class="btn btn-go" type="submit">Continue</button><a class="btn" href="<?= ad_url('admin_quizzes') ?>">Cancel</a></div></form><?php endif; ?></div>
<?php ad_close(); ?>
