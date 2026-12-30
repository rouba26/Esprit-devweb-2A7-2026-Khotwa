<?php /* Attend : $r (saved or null), $f, $links, $targets, $places, $levels, $errors */
ad_open($r ? 'Edit “' . $r['titre'] . '”' : 'Add a suggestion', '', [], ['Suggestions', ad_url('admin_so_advice')]);
$names = ['dimension' => ['Situations', 'Shown when these are high in the answers.'], 'pattern' => ['Patterns', 'Shown when one of these is recognised.'], 'motivation' => ['Wishes', 'Shown when the person says they want this.']]; ?>
<div class="box fm"><?php render_errors($errors); ?>
  <form method="post" data-keep action="<?= ad_url('admin_so_advice_form', $r ? ['id' => $r['id']] : []) ?>"><?= csrf_field() ?>
    <div><label for="titre">Title</label><input id="titre" name="titre" maxlength="150" required value="<?= e($f['titre']) ?>"></div>
    <div><label for="description">Why it can help</label><textarea id="description" name="description" rows="3" maxlength="500" required><?= e($f['description']) ?></textarea></div>
    <div><label for="action_concrete">First thing to do</label><textarea id="action_concrete" name="action_concrete" rows="2" maxlength="300" required><?= e($f['action_concrete']) ?></textarea></div>
    <div class="g">
      <div><label for="type">Kind</label><select id="type" name="type"><?= ad_options(SO_RECO_TYPES, $f['type']) ?></select></div>
      <div><label for="lien">Button leads to</label><select id="lien" name="lien"><?= ad_options($places, $f['lien']) ?></select></div>
      <div><label for="niveau_min">Who sees it</label><select id="niveau_min" name="niveau_min"><?= ad_options($levels, $f['niveau_min']) ?></select></div>
      <div><label for="categorie">Topic</label><select id="categorie" name="categorie"><option value="">All topics</option><?= ad_options(SO_CATEGORIES, $f['categorie']) ?></select></div>
      <div><label for="priorite">Priority <small>5 comes first</small></label><select id="priorite" name="priorite"><?= ad_options([5 => '5', 4 => '4', 3 => '3', 2 => '2', 1 => '1'], $f['priorite']) ?></select></div>
    </div>
    <?php foreach ($targets as $t => $list): ?><fieldset><legend><?= $names[$t][0] ?></legend><p class="hint" style="margin:0"><?= $names[$t][1] ?></p><div class="cks"><?php foreach ($list as $c => $l): ?><label class="ck"><input type="checkbox" name="<?= $t ?>[]" value="<?= e($c) ?>"<?= in_array((string) $c, $links[$t], true) ? ' checked' : '' ?>> <?= e($l) ?></label><?php endforeach; ?></div></fieldset><?php endforeach; ?>
    <label class="ck"><input type="checkbox" name="actif" value="1"<?= $f['actif'] ? ' checked' : '' ?>> Use this suggestion</label>
    <div class="fm-end"><button class="btn btn-go" type="submit"><?= $r ? 'Save' : 'Add the suggestion' ?></button><a class="btn" href="<?= ad_url('admin_so_advice') ?>">Cancel</a></div>
  </form></div>
<?php ad_close(); ?>
