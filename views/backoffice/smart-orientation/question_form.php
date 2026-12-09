<?php
// Form to add or change a question (back office)
// $existing = the question from the database (null when we add a new one)
// $q = the question to show in the form
if ($existing) {
    $pageTitle = 'Modifier une question';
} else {
    $pageTitle = 'Nouvelle question';
}
$soAdminTab = 'questions';
$currentPage = 'orientation';
$isOrientationPage = true;

// at least 3 lines of answers in the form
$opts = $q->getOptions();
while (count($opts) < 3) {
    $opts[] = ['label' => '', 'valeur' => ''];
}

// a question already used in answers: its category can not change
$locked = $existing && $existing->getUsage() > 0;

// link of the form
$formAction = 'index.php?action=admin_so_question_form';
if ($existing) {
    $formAction = $formAction . '&amp;id=' . $existing->getId();
}

// questions that use this question as a condition
$dependentTexts = [];
foreach ($dependents as $d) {
    $dependentTexts[] = mb_strimwidth($d->getTexte(), 0, 50, '…') . ' (ordre ' . $d->getOrdre() . ', seuil ' . $d->getConditionValeur() . ')';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php include_once BACK_INC . 'head.php'; ?>
</head>
<body>
<?php include_once BACK_INC . 'sidebar.php'; ?>
<?php include __DIR__ . '/_nav.php'; ?>
<div class="card form-card wide">
  <?php render_errors($errors); ?>
  <?php if ($locked): ?><div class="soa-locked">Question utilisée dans <?= $existing->getUsage() ?> réponse(s) : la catégorie est verrouillée et la question ne peut plus être supprimée. Les anciennes évaluations gardent leur copie figée (texte, valeurs, coefficient).</div><?php endif; ?>
  <?php if ($dependents): ?><div class="soa-locked">Sert de condition à : <?= e(implode(' · ', $dependentTexts)) ?>. L'ordre et les valeurs doivent rester compatibles.</div><?php endif; ?>
  <form method="post" action="<?= $formAction ?>">
    <?= csrf_field() ?>
    <label for="texte">Texte de la question</label><input id="texte" type="text" name="texte" value="<?= e($q->getTexte()) ?>" required maxlength="255">
    <label for="aide">Aide affichée <small>(facultatif)</small></label><input id="aide" type="text" name="aide" value="<?= e((string) $q->getAide()) ?>" maxlength="255">
    <div class="row2">
      <div><label for="categorie">Catégorie</label><select id="categorie" name="categorie" <?php if ($locked) { echo 'disabled'; } ?>><?php foreach (SO_CATEGORIES as $key => $label): ?><option value="<?= $key ?>" <?php if ($q->getCategorie() === $key) { echo 'selected'; } ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
      <div><label for="type">Type</label><select id="type" name="type"><?php foreach (QuestionController::TYPES as $key => $label): ?><option value="<?= $key ?>" <?php if ($q->getType() === $key) { echo 'selected'; } ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
      <div><label for="dimension">Dimension mesurée</label><select id="dimension" name="dimension"><?php foreach (SO_DIMENSIONS as $key => $label): ?><option value="<?= $key ?>" <?php if ($q->getDimension() === $key) { echo 'selected'; } ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
      <div><label for="niveau">Rôle dans le moteur adaptatif</label><select id="niveau" name="niveau"><?php foreach (QuestionController::NIVEAUX_Q as $key => $label): ?><option value="<?= $key ?>" <?php if ($q->getNiveau() === $key) { echo 'selected'; } ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
      <div><label for="coefficient">Coefficient <small>(0 = motivation, non notée)</small></label><input id="coefficient" type="number" name="coefficient" step="0.25" min="0" max="5" value="<?= e((string) $q->getCoefficient()) ?>" required></div>
      <div><label for="ordre">Ordre</label><input id="ordre" type="number" name="ordre" min="1" max="999" value="<?= $q->getOrdre() ?>" required></div>
      <div><label for="groupe">Groupe anti-répétition <small>(facultatif)</small></label><input id="groupe" type="text" name="groupe" value="<?= e((string) $q->getGroupe()) ?>" maxlength="40" placeholder="ex. alc_controle"></div>
      <div><label for="code">Code <small>(facultatif)</small></label><input id="code" type="text" name="code" value="<?= e((string) $q->getCode()) ?>" maxlength="30"></div>
    </div>
    <div class="soa-help">Moteur adaptatif : les questions de <b>dépistage</b> sont posées à tout le monde ; celles d'<b>approfondissement</b> seulement si la catégorie le justifie et si leur dimension n'est pas déjà couverte. Deux questions du même <b>groupe</b> ne sont jamais posées ensemble.</div>

    <fieldset class="pro-fields"><legend>Réponses (2 à 8)</legend>
      <table class="soa-rows"><thead><tr><th>Libellé</th><th style="width:110px">Valeur (0-10)</th><th style="width:170px">Code motivation</th><th></th></tr></thead>
        <tbody id="opt-rows" data-rows><?php foreach ($opts as $o):
          // -1 means "no value": the field stays empty
          $optValue = $o['valeur'];
          if ($optValue === -1) {
              $optValue = '';
          }
          $optCode = get_value($o, 'code', ''); ?>
          <tr><td><input type="text" name="opt_label[]" value="<?= e((string) $o['label']) ?>" maxlength="150"></td>
            <td><input type="number" name="opt_valeur[]" value="<?= e((string) $optValue) ?>" min="0" max="10"></td>
            <td><select name="opt_code[]"><option value="">—</option><?php foreach (SO_MOTIVATIONS as $key => $label): ?><option value="<?= $key ?>" <?php if ($optCode === $key) { echo 'selected'; } ?>><?= e($label) ?></option><?php endforeach; ?></select></td>
            <td><button type="button" class="btn btn-sm btn-ghost" data-del-row aria-label="Retirer">✕</button></td></tr><?php endforeach; ?></tbody></table>
      <button type="button" class="btn btn-sm" data-add-row="opt-rows" data-max="8">+ Ajouter une réponse</button>
      <p class="hint">Échelle : valeurs strictement croissantes. Oui/Non : exactement 2 réponses. Au moins une valeur &gt; 0, pas de doublon.</p>
    </fieldset>

    <fieldset class="pro-fields"><legend>Condition d'affichage (facultatif)</legend>
      <div class="row2">
        <div><label for="cq">Afficher seulement si la question</label><select id="cq" name="condition_question_id"><option value="">— aucune condition —</option>
          <?php foreach ($allQuestions as $o): ?><option value="<?= $o->getId() ?>" <?php if ($q->getConditionQuestionId() === $o->getId()) { echo 'selected'; } ?>>[<?= so_cat($o->getCategorie()) ?> · <?= $o->getOrdre() ?>] <?= e(mb_strimwidth($o->getTexte(), 0, 60, '…')) ?> (<?= $o->getMinValeur() ?>–<?= $o->getMaxValeur() ?>)</option><?php endforeach; ?></select></div>
        <div class="row2"><div><label for="co">Opérateur</label><select id="co" name="condition_operateur"><?php foreach (['>=', '<=', '='] as $op): ?><option <?php if ($q->getConditionOperateur() === $op) { echo 'selected'; } ?>><?= e($op) ?></option><?php endforeach; ?></select></div>
          <div><label for="cv">Seuil</label><input id="cv" type="number" name="condition_valeur" min="0" max="10" value="<?= e((string) $q->getConditionValeur()) ?>"></div></div>
      </div>
      <p class="hint">La question conditionnelle doit être de la même catégorie, placée avant (ordre inférieur), avec un seuil compris dans ses valeurs. Les conditions circulaires sont refusées.</p>
    </fieldset>
    <label class="check"><input type="checkbox" name="actif" value="1" <?php if ($q->getActif()) { echo 'checked'; } ?>> Question active</label>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Enregistrer</button><a class="btn btn-ghost" href="index.php?action=admin_so_questions">Annuler</a></div>
  </form>
</div>
<?php include_once BACK_INC . 'footer.php'; ?>
<?php include_once BACK_INC . 'scripts.php'; ?>
</body>
</html>
