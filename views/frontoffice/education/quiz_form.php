<?php $pageTitle=$quiz?'Edit the quiz':'Create the quiz'; $currentPage='academy'; $selectedGameType=$_POST['game_type']??$quiz['game_type']??'questions'; $isQuestionQuiz=$selectedGameType==='questions'; ?>
<!DOCTYPE html><html lang="en"><head><?php $homeLook=true; $place='library'; require FRONT_INC.'head.php'; ?></head><body id="top" class="acct pl pl-library">
<?php require FRONT_INC.'public_nav.php'; ?>
<main class="edu edu-plain" id="main"><h1><?= e($pageTitle) ?></h1><p>Lesson: <strong><?= e($lesson['titre']) ?></strong></p><?php render_errors($errors); ?>
<style>
/* Hide the entire question builder whenever a non-question activity is selected,
   even if JavaScript is delayed, blocked, or fails to initialize. */
#quiz-editor:has(input[name="game_type"]:checked:not([value="questions"])) #question-settings,
#quiz-editor:has(input[name="game_type"]:checked:not([value="questions"])) #question-builder-actions {
  display: none !important;
}
</style>
<form method="post" class="card edu-form" id="quiz-editor" data-game-type="<?= e($selectedGameType) ?>"><?= csrf_field() ?>
<label>Content title <input name="titre" maxlength="150" required value="<?= e($_POST['titre']??$quiz['titre']??'') ?>"></label>
<fieldset class="quiz-question"><legend>What do you want to add to this lesson?</legend>
<label class="quiz-option"><input type="radio" name="game_type" value="questions" <?= $selectedGameType==='questions'?'checked':'' ?>> Quiz with questions</label>
<label class="quiz-option"><input type="radio" name="game_type" value="chess" <?= $selectedGameType==='chess'?'checked':'' ?>> Chess, against a small bot</label>
<label class="quiz-option"><input type="radio" name="game_type" value="memory" <?= $selectedGameType==='memory'?'checked':'' ?>> Memory match, find the pairs</label>
<label class="quiz-option"><input type="radio" name="game_type" value="connect4" <?= $selectedGameType==='connect4'?'checked':'' ?>> Connect four, line up four discs</label>
</fieldset>
<div id="question-settings" <?= $isQuestionQuiz?'':'hidden' ?>><label>Pass mark <input type="number" min="1" name="score_passage" <?= $isQuestionQuiz?'':'disabled' ?> required value="<?= e($_POST['score_passage']??$quiz['score_passage']??3) ?>"></label>
<div id="question-list">
<?php $formQuestions=$questions ?: [['texte'=>'','options'=>['','','',''],'bonne'=>0,'explication'=>''],['texte'=>'','options'=>['','','',''],'bonne'=>0,'explication'=>''],['texte'=>'','options'=>['','','',''],'bonne'=>0,'explication'=>'']]; ?>
<?php foreach($formQuestions as $i=>$q): ?><fieldset class="quiz-question question-editor"><legend>Question <?= $i+1 ?></legend>
<label>Text <input name="question[]" <?= $isQuestionQuiz?'':'disabled' ?> required maxlength="500" value="<?= e($q['texte']??'') ?>"></label>
<div class="option-list"><?php foreach(($q['options']??['','','','']) as $j=>$op): ?><label>Option <?= $j+1 ?> <input name="options[<?= $i ?>][]" <?= $isQuestionQuiz?'':'disabled' ?> required maxlength="200" value="<?= e($op) ?>"></label><?php endforeach; ?></div>
<label>Index of the correct answer (starts at 0) <input type="number" name="correct[]" min="0" max="5" <?= $isQuestionQuiz?'':'disabled' ?> required value="<?= (int)($q['bonne']??0) ?>"></label>
<label>Explanation <textarea name="explanation[]" rows="2" maxlength="1000" <?= $isQuestionQuiz?'':'disabled' ?>><?= e($q['explication']??'') ?></textarea></label>
</fieldset><?php endforeach; ?>
</div>
</div>
<div id="question-builder-actions" <?= $isQuestionQuiz?'':'hidden' ?>><button class="btn btn-ghost" type="button" id="add-question">Add a question</button>
<p class="hint">At least 3 questions. Give each question 2 to 6 options. <span data-nojs>The index of the correct answer starts at 0.</span></p></div>
<button class="btn btn-primary" type="submit">Save</button> <a href="index.php?action=lesson_mine">Cancel</a>
</form></main>
<?php require FRONT_INC.'public_footer.php'; require FRONT_INC.'scripts.php'; ?><script src="js/home-template.js?v=58"></script><script src="<?= so_asset('js/education.js') ?>"></script><script src="<?= so_asset('js/quiz-form.js') ?>"></script></body></html>
