<?php /* Attend : $q (shown), $existing (saved, or null), $errors, $allQuestions, $dependents */
ad_open($existing ? 'Edit a question' : 'Add a question', '', [], ['Questions', ad_url('admin_so_questions')]);
$opts = $q->getOptions(); while (count($opts) < 3) { $opts[] = ['label' => '', 'valeur' => '']; }
$locked = $existing && $existing->getUsage() > 0; ?>
<div class="box fm">
  <?php render_errors($errors); ?>
  <?php if ($locked): ?><p class="note">This question has <?= $existing->getUsage() ?> saved <?= $existing->getUsage() === 1 ? 'answer' : 'answers' ?>. Its topic is fixed, and past results keep the text and scores they were made with.</p><?php endif; ?>
  <?php if ($dependents): ?><p class="note note-w">Other questions wait for the answer to this one: <?= e(implode('; ', array_map(static fn($d) => mb_strimwidth($d->getTexte(), 0, 60, '…') . ' (position ' . $d->getOrdre() . ')', $dependents))) ?>. Keep its position before theirs.</p><?php endif; ?>
  <form method="post" data-keep action="<?= ad_url('admin_so_question_form', $existing ? ['id' => $existing->getId()] : []) ?>"><?= csrf_field() ?>
    <div><label for="texte">Question</label><input id="texte" type="text" name="texte" value="<?= e($q->getTexte()) ?>" required maxlength="255"></div>
    <div><label for="aide">Help text <small>optional, shown under the question</small></label><input id="aide" type="text" name="aide" value="<?= e((string) $q->getAide()) ?>" maxlength="255"></div>
    <div class="g">
      <div><label for="categorie">Topic</label><select id="categorie" name="categorie"<?= $locked ? ' disabled' : '' ?>><?= ad_options(SO_CATEGORIES, $q->getCategorie()) ?></select></div>
      <div><label for="dimension">What it measures</label><select id="dimension" name="dimension"><?= ad_options(SO_DIMENSIONS, $q->getDimension()) ?></select></div>
      <div><label for="type">Kind of answer</label><select id="type" name="type"><?= ad_options(QuestionController::TYPES, $q->getType()) ?></select></div>
      <div><label for="niveau">When it is asked</label><select id="niveau" name="niveau"><?= ad_options(QuestionController::NIVEAUX_Q, $q->getNiveau()) ?></select></div>
      <div><label for="coefficient">Weight in the score <small>0 to 5</small></label><input id="coefficient" type="number" name="coefficient" step="0.25" min="0" max="5" value="<?= e((string) $q->getCoefficient()) ?>" required></div>
      <div><label for="ordre">Position</label><input id="ordre" type="number" name="ordre" min="1" max="999" value="<?= $q->getOrdre() ?>" required></div>
    </div>
    <p class="hint">Use weight 0 only for motivation questions, which are not scored.</p>
    <fieldset><legend>Answers, 2 to 8</legend>
      <div class="opt"><table><thead><tr><th>Text</th><th style="width:100px">Score, 0-10</th><th style="width:220px">Wish <small>motivation only</small></th><th style="width:80px"><span class="sr">Remove</span></th></tr></thead>
        <tbody id="opt-rows" data-rows><?php foreach ($opts as $o): ?><tr>
          <td><input type="text" name="opt_label[]" aria-label="Text of the answer" value="<?= e((string) $o['label']) ?>" maxlength="150"></td><td><input type="number" name="opt_valeur[]" aria-label="Score" value="<?= $o['valeur'] === -1 ? '' : e((string) $o['valeur']) ?>" min="0" max="10"></td>
          <td><select name="opt_code[]" aria-label="Wish"><option value="">None</option><?= ad_options(SO_MOTIVATIONS, $o['code'] ?? '') ?></select></td><td><button type="button" class="do do-no" data-del-row>Remove</button></td></tr><?php endforeach; ?></tbody></table></div>
      <div><button type="button" class="btn" data-add-row="opt-rows" data-max="8">Add an answer</button></div>
      <p class="hint">A scale goes from the lowest score to the highest. Yes / No has exactly two answers.</p>
    </fieldset>
    <fieldset><legend>Ask it only after a certain answer <small>optional</small></legend>
      <div><label for="cq">Earlier question</label><select id="cq" name="condition_question_id"><option value="">No condition, always possible</option><?php foreach ($allQuestions as $o): ?><option value="<?= $o->getId() ?>"<?= $q->getConditionQuestionId() === $o->getId() ? ' selected' : '' ?>><?= so_cat($o->getCategorie()) ?>, <?= $o->getOrdre() ?>: <?= e(mb_strimwidth($o->getTexte(), 0, 70, '…')) ?> (scores <?= $o->getMinValeur() ?> to <?= $o->getMaxValeur() ?>)</option><?php endforeach; ?></select></div>
      <div class="g"><div><label for="co">Its score must be</label><select id="co" name="condition_operateur"><?= ad_options(['>=' => 'at least', '<=' => 'at most', '=' => 'equal to'], $q->getConditionOperateur()) ?></select></div><div><label for="cv">This number</label><input id="cv" type="number" name="condition_valeur" min="0" max="10" value="<?= e((string) $q->getConditionValeur()) ?>"></div></div>
      <p class="hint">The earlier question needs the same topic and a lower position.</p>
    </fieldset>
    <fieldset><legend>For the team <small>optional</small></legend>
      <div class="g"><div><label for="code">Code <small>capitals, numbers, _</small></label><input id="code" type="text" name="code" value="<?= e((string) $q->getCode()) ?>" maxlength="30"></div><div><label for="groupe">Similar questions group</label><input id="groupe" type="text" name="groupe" value="<?= e((string) $q->getGroupe()) ?>" maxlength="40" placeholder="alc_controle"></div></div>
      <p class="hint">Two questions of the same group are never asked together.</p>
    </fieldset>
    <label class="ck"><input type="checkbox" name="actif" value="1"<?= $q->getActif() ? ' checked' : '' ?>> Use this question</label>
    <div class="fm-end"><button class="btn btn-go" type="submit"><?= $existing ? 'Save' : 'Add the question' ?></button><a class="btn" href="<?= ad_url('admin_so_questions') ?>">Cancel</a></div>
  </form>
</div>
<?php ad_close(['js/orientation.js']); ?>
