<?php /* Attend : $lesson, $quiz (or null), $questions, $errors. Same field names and ids as the page of professionals (js/education.js, js/quiz-form.js). */
ad_open($quiz ? 'Edit a quiz or a game' : 'Add a quiz or a game', 'For the lesson “' . $lesson['titre'] . '”.', [], ['Quizzes and games', ad_url('admin_quizzes')]);
$type = $_POST['game_type'] ?? $quiz['game_type'] ?? 'questions'; $isQ = $type === 'questions'; $off = $isQ ? '' : ' disabled'; $games = ['questions' => 'Quiz with questions', 'chess' => 'Chess, against a small bot', 'memory' => 'Memory match, find the pairs', 'connect4' => 'Connect four, line up four discs'];
if ($_POST && is_array($_POST['question'] ?? null)) { $questions = []; foreach ($_POST['question'] as $i => $t) { $o = $_POST['options'][$i] ?? []; $questions[] = ['texte' => is_string($t) ? $t : '', 'options' => is_array($o) ? array_filter($o, 'is_string') : [], 'bonne' => (int) ($_POST['correct'][$i] ?? 0), 'explication' => is_string($_POST['explanation'][$i] ?? null) ? $_POST['explanation'][$i] : '']; } }
if (!$questions) { $questions = array_fill(0, 3, ['texte' => '', 'options' => ['', '', '', ''], 'bonne' => 0, 'explication' => '']); } ?>
<div class="box fm qz"><?php render_errors($errors); ?>
  <form method="post" id="quiz-editor" data-keep data-game-type="<?= e($type) ?>" action="<?= ad_url('admin_quiz_form', $quiz ? ['id' => $quiz['id']] : ['lesson_id' => $lesson['id']]) ?>"><?= csrf_field() ?>
    <div><label for="titre">Title</label><input id="titre" name="titre" maxlength="150" required value="<?= e($_POST['titre'] ?? $quiz['titre'] ?? '') ?>"></div>
    <fieldset class="choice"><legend>Kind</legend><?php foreach ($games as $k => $l): ?><label class="ck"><input type="radio" name="game_type" value="<?= $k ?>"<?= $type === $k ? ' checked' : '' ?>> <?= e($l) ?></label><?php endforeach; ?></fieldset>
    <div id="question-settings"<?= $isQ ? '' : ' hidden' ?>><label>Right answers needed to pass <input type="number" min="1" max="30" name="score_passage" required<?= $off ?> value="<?= e((string) ($_POST['score_passage'] ?? $quiz['score_passage'] ?? 3)) ?>"></label>
      <div id="question-list"><?php foreach (array_values($questions) as $i => $q): ?><fieldset class="question-editor"><legend>Question <?= $i + 1 ?></legend>
        <label>Text <input name="question[]" required maxlength="500"<?= $off ?> value="<?= e($q['texte'] ?? '') ?>"></label>
        <div class="option-list"><?php foreach (array_values($q['options'] ?? ['', '', '', '']) as $j => $op): ?><label>Option <?= $j + 1 ?> <input name="options[<?= $i ?>][]" required maxlength="200"<?= $off ?> value="<?= e($op) ?>"></label><?php endforeach; ?></div>
        <label>Index of the correct answer (starts at 0) <input type="number" name="correct[]" min="0" max="5" required<?= $off ?> value="<?= (int) ($q['bonne'] ?? 0) ?>"></label>
        <label>Explanation <textarea name="explanation[]" rows="2" maxlength="1000"<?= $off ?>><?= e($q['explication'] ?? '') ?></textarea></label>
      </fieldset><?php endforeach; ?></div></div>
    <div id="question-builder-actions"<?= $isQ ? '' : ' hidden' ?>><button class="btn" type="button" id="add-question">Add a question</button><p class="hint">3 to 30 questions. Mark the right answer under each question. <span data-nojs>The first option is number 0.</span></p></div>
    <div class="fm-end"><button class="btn btn-go" type="submit"><?= $quiz ? 'Save' : 'Add to the lesson' ?></button><a class="btn" href="<?= ad_url('admin_quizzes') ?>">Cancel</a></div>
  </form></div>
<?php ad_close(['js/education.js', 'js/quiz-form.js']); ?>
