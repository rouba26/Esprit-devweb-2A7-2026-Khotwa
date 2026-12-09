<?php $pageTitle='Quiz · '.$quiz['lesson_title']; $currentPage='academy'; ?>
<!DOCTYPE html><html lang="fr"><head><?php require FRONT_INC.'head.php'; ?></head><body id="top">
<?php require FRONT_INC.'spinner.php'; require FRONT_INC.'navbar.php'; ?>
<main class="page container"><h1><?= e($quiz['titre']) ?></h1><p class="hint">Choisis une seule réponse par question. Les corrections apparaîtront après l’envoi.</p><?php render_errors($errors); ?>
<form method="post" class="card edu-form"><?= csrf_field() ?>
<?php foreach($questions as $i=>$q): ?><fieldset class="quiz-question"><legend><?= ($i+1).'. '.e($q['texte']) ?></legend>
<?php foreach($q['options'] as $j=>$option): ?><label class="quiz-option"><input type="radio" name="answer[<?= (int)$i ?>]" value="<?= (int)$j ?>" required> <?= e($option) ?></label><?php endforeach; ?>
</fieldset><?php endforeach; ?>
<button class="btn btn-primary" type="submit">Valider mes réponses</button></form></main>
<?php require FRONT_INC.'footer.php'; ?><script src="js/main.js"></script></body></html>
