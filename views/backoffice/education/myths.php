<?php /* Attend : $myths, $edit, $errors, $old */
$f = $old ?? $edit ?? ['statement' => '', 'explanation' => '', 'is_fact' => -1, 'categorie' => 'alcool', 'actif' => 1];
ad_open('Myth or fact', 'One statement a day: members answer “myth” or “fact”, then read the explanation.', [], $edit ? ['Myth or fact', ad_url('admin_myths')] : []);
$cat = ad_get('categorie', array_keys(LESSON_CATEGORIES)); $rows = array_values(array_filter($myths, static fn($m) => $cat === '' || $m['categorie'] === $cat)); $rows = ad_search($rows, ad_get('q'), static fn($m) => $m['statement']); [$list, $page, $pages, $total] = ad_slice($rows);
$form = static function () use ($f, $edit, $errors): void { ?>
<section class="box fm" id="form"><h2><?= $edit ? 'Edit a statement' : 'Add a statement' ?></h2><?php render_errors($errors); ?>
  <form method="post" action="<?= ad_url('admin_myths', $edit ? ['id' => $edit['id']] : []) ?>"><?= csrf_field() ?>
    <div><label for="statement">Statement <small>10 to 255 characters</small></label><textarea id="statement" name="statement" rows="2" maxlength="255" required><?= e($f['statement']) ?></textarea></div>
    <fieldset class="choice"><legend>The right answer</legend><div class="cks"><label class="ck"><input type="radio" name="is_fact" value="0" required<?= (int) $f['is_fact'] === 0 ? ' checked' : '' ?>> Myth</label><label class="ck"><input type="radio" name="is_fact" value="1"<?= (int) $f['is_fact'] === 1 ? ' checked' : '' ?>> Fact</label></div></fieldset>
    <div><label for="explanation">Explanation <small>shown after the answer, 20 to 600 characters</small></label><textarea id="explanation" name="explanation" rows="4" maxlength="600" required><?= e($f['explanation']) ?></textarea></div>
    <div><label for="categorie">Topic</label><select id="categorie" name="categorie"><?= ad_options(LESSON_CATEGORIES, $f['categorie']) ?></select></div>
    <label class="ck"><input type="checkbox" name="actif" value="1"<?= (int) $f['actif'] ? ' checked' : '' ?>> Show it to members</label>
    <div class="fm-end"><button class="btn btn-go" type="submit"><?= $edit ? 'Save' : 'Add the statement' ?></button><?php if ($edit): ?><a class="btn" href="<?= ad_url('admin_myths') ?>">Cancel</a><?php endif; ?></div>
  </form></section>
<?php }; if ($edit || $errors) { $form(); } ?>
<section class="box">
  <?php ad_filter('admin_myths', ['q' => ['Words in the statement', null], 'categorie' => ['All topics', LESSON_CATEGORIES]], $total, 'statement', 'statements'); ?>
  <?php if (!$list): ad_empty('No statement matches'); else: ?>
  <div class="tw"><table><thead><tr><th>Statement</th><th>Answer</th><th>Topic</th><th>Answers</th><th>Right</th><th>State</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($list as $m): $n = (int) $m['answers']; $about = mb_strimwidth($m['statement'], 0, 60, '…'); ?><tr><td><strong><?= e($m['statement']) ?></strong></td><td><?= (int) $m['is_fact'] ? 'Fact' : 'Myth' ?></td><td><?= e(lesson_category_label($m['categorie'])) ?></td><td class="num"><?= $n ?></td><td class="num"><?= $n ? (int) $m['success'] . '%' : '<span class="none">none</span>' ?></td><td><?= (int) $m['actif'] ? ad_tag('Shown', 'ok') : ad_tag('Hidden', 'off') ?></td>
    <td class="acts"><?= ad_edit('admin_myths', ['id' => $m['id']], $about) ?><?= ad_do('admin_myth_toggle', (int) $m['id'], (int) $m['actif'] ? 'Hide' : 'Show', ['about' => $about]) ?><?= ad_do('admin_myth_delete', (int) $m['id'], 'Delete', ['about' => $about, 'danger' => true, 'confirm' => 'Delete this statement and the ' . $n . ' answers of members? This cannot be undone.']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php ad_pager($page, $pages); endif; ?>
</section>
<?php if (!$edit && !$errors) { $form(); } ad_close(); ?>
