<?php $pageTitle=$quiz?'Modifier le quiz':'Créer le quiz'; $currentPage='academy'; $selectedGameType=$_POST['game_type']??$quiz['game_type']??'questions'; $isQuestionQuiz=$selectedGameType==='questions'; ?>
<!DOCTYPE html><html lang="fr"><head><?php require FRONT_INC.'head.php'; ?></head><body id="top">
<?php require FRONT_INC.'spinner.php'; require FRONT_INC.'navbar.php'; ?>
<main class="page container"><h1><?= e($pageTitle) ?></h1><p>Leçon : <strong><?= e($lesson['titre']) ?></strong></p><?php render_errors($errors); ?>
<style>
/* Hide the entire question builder whenever a non-question activity is selected,
   even if JavaScript is delayed, blocked, or fails to initialize. */
#quiz-editor:has(input[name="game_type"]:checked:not([value="questions"])) #question-settings,
#quiz-editor:has(input[name="game_type"]:checked:not([value="questions"])) #question-builder-actions {
  display: none !important;
}
</style>
<form method="post" class="card edu-form" id="quiz-editor" data-game-type="<?= e($selectedGameType) ?>"><?= csrf_field() ?>
<label>Titre du contenu <input name="titre" maxlength="150" required value="<?= e($_POST['titre']??$quiz['titre']??'') ?>"></label>
<fieldset class="quiz-question"><legend>Que veux-tu ajouter à cette leçon ?</legend>
<label class="quiz-option"><input type="radio" name="game_type" value="questions" <?= $selectedGameType==='questions'?'checked':'' ?>> Quiz avec questions</label>
<label class="quiz-option"><input type="radio" name="game_type" value="chess" <?= $selectedGameType==='chess'?'checked':'' ?>> ♟ Chess — échecs à deux joueurs</label>
<label class="quiz-option"><input type="radio" name="game_type" value="memory" <?= $selectedGameType==='memory'?'checked':'' ?>> 🃏 Memory Match — paires, score et chronomètre</label>
<label class="quiz-option"><input type="radio" name="game_type" value="connect4" <?= $selectedGameType==='connect4'?'checked':'' ?>> 🔴 Connect Four — aligner quatre jetons</label>
</fieldset>
<div id="question-settings" <?= $isQuestionQuiz?'':'hidden' ?>><label>Seuil de réussite <input type="number" min="1" name="score_passage" <?= $isQuestionQuiz?'':'disabled' ?> required value="<?= e($_POST['score_passage']??$quiz['score_passage']??3) ?>"></label>
<div id="question-list">
<?php $formQuestions=$questions ?: [['texte'=>'','options'=>['','','',''],'bonne'=>0,'explication'=>''],['texte'=>'','options'=>['','','',''],'bonne'=>0,'explication'=>''],['texte'=>'','options'=>['','','',''],'bonne'=>0,'explication'=>'']]; ?>
<?php foreach($formQuestions as $i=>$q): ?><fieldset class="quiz-question question-editor"><legend>Question <?= $i+1 ?></legend>
<label>Texte <input name="question[]" <?= $isQuestionQuiz?'':'disabled' ?> required maxlength="500" value="<?= e($q['texte']??'') ?>"></label>
<div class="option-list"><?php foreach(($q['options']??['','','','']) as $j=>$op): ?><label>Option <?= $j+1 ?> <input name="options[<?= $i ?>][]" <?= $isQuestionQuiz?'':'disabled' ?> required maxlength="200" value="<?= e($op) ?>"></label><?php endforeach; ?></div>
<label>Index de la bonne réponse (commence à 0) <input type="number" name="correct[]" min="0" max="5" <?= $isQuestionQuiz?'':'disabled' ?> required value="<?= (int)($q['bonne']??0) ?>"></label>
<label>Explication <textarea name="explanation[]" rows="2" maxlength="1000" <?= $isQuestionQuiz?'':'disabled' ?>><?= e($q['explication']??'') ?></textarea></label>
</fieldset><?php endforeach; ?>
</div>
</div>
<div id="question-builder-actions" <?= $isQuestionQuiz?'':'hidden' ?>><button class="btn btn-ghost" type="button" id="add-question">+ Ajouter une question</button>
<p class="hint">Minimum 3 questions. Pour chaque question, ajoute 2 à 6 options. L’index de la bonne réponse commence à 0.</p></div>
<button class="btn btn-primary" type="submit">Enregistrer</button> <a href="index.php?action=lesson_mine">Annuler</a>
</form></main>
<?php require FRONT_INC.'footer.php'; ?><script src="js/main.js"></script><script src="js/education.js"></script><script src="js/quiz-form.js"></script></body></html>
