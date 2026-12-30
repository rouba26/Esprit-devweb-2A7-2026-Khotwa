<?php /* Attend : $idea (saved or null), $f, $errors, $themes, $focuses */
ad_open($idea ? 'Edit a goal' : 'Add a goal', 'Members who already have this goal keep the text they chose.', [], ['Suggested goals', ad_url('m3_admin_ideas')]);
$names = static function (array $l): array { $o = []; foreach ($l as $c => $x) { $o[$c] = is_array($x) ? (string) ($x[0] ?? $x['name'] ?? $c) : (string) $x; } return $o; }; $who = $names($focuses); unset($who['none']); $dims = array_filter(explode(',', $f['dims'])); ?>
<div class="box fm"><?php render_errors($errors); ?>
  <p class="note note-w">A goal never asks anyone to stop alcohol or a substance alone. Stopping suddenly can be dangerous and is planned with a professional.</p>
  <form method="post" data-keep action="<?= ad_url('m3_admin_idea_form', $idea ? ['code' => $idea['code']] : []) ?>"><?= csrf_field() ?>
    <div><label for="title">Goal <small>starts with a verb</small></label><input id="title" name="title" maxlength="120" required value="<?= e($f['title']) ?>"></div>
    <div><label for="why">Why it helps</label><textarea id="why" name="why" rows="2" maxlength="400" required><?= e($f['why']) ?></textarea></div>
    <div class="g"><div><label for="theme">Subject</label><select id="theme" name="theme" required><option value="">Choose</option><?= ad_options($names($themes), $f['theme']) ?></select></div>
      <div><label for="focus">Suggested to</label><select id="focus" name="focus"><option value="">Everyone</option><?= ad_options($who, $f['focus']) ?></select></div>
      <div><label for="size">Size</label><select id="size" name="size"><?= ad_options(['small' => 'Small, a few minutes', 'medium' => 'Medium, some days', 'big' => 'Big, takes time'], $f['size']) ?></select></div></div>
    <div class="g"><div><label for="rhythm">Rhythm</label><select id="rhythm" name="rhythm"><?= ad_options(['once' => 'Once', 'daily' => 'On several days', 'weekly' => 'On several weeks'], $f['rhythm']) ?></select></div>
      <div data-if="rhythm=daily|weekly"><label for="times">How many times <small>2 to 60 days, or 2 to 12 weeks</small></label><input id="times" name="times" type="number" min="2" max="60" value="<?= max(2, (int) $f['times']) ?>"></div></div>
    <div class="g"><div><label for="ask">When it is done, ask for</label><select id="ask" name="ask"><?= ad_options(['simple' => 'Nothing', 'feeling' => 'How it felt', 'question' => 'An answer to a question', 'note' => 'A private note'], $f['ask']) ?></select></div>
      <div data-if="ask=question|note"><label for="question">The question</label><input id="question" name="question" maxlength="200" value="<?= e($f['question']) ?>"></div></div>
    <fieldset><legend>Suggest it first when the self-assessment shows <small>optional</small></legend><div class="cks"><?php foreach (array_diff_key(SO_DIMENSIONS, ['motivation' => 1]) as $c => $l): ?><label class="ck"><input type="checkbox" name="dims[]" value="<?= e($c) ?>"<?= in_array($c, $dims, true) ? ' checked' : '' ?>> <?= e($l) ?></label><?php endforeach; ?></div></fieldset>
    <label class="ck"><input type="checkbox" name="active" value="1"<?= $f['active'] ? ' checked' : '' ?>> Suggest this goal to members</label>
    <div class="fm-end"><button class="btn btn-go" type="submit"><?= $idea ? 'Save' : 'Add the goal' ?></button><a class="btn" href="<?= ad_url('m3_admin_ideas') ?>">Cancel</a></div>
  </form></div>
<?php ad_close(); ?>
