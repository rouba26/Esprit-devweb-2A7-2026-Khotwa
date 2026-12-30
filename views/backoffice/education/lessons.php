<?php /* Attend : $lessons, $quizLessons (ids of lessons with a quiz) */
ad_open('Lessons', 'Professionals write drafts; you check and publish them. An edited lesson goes back to draft unless you publish it again.', [['Add a lesson', ad_url('admin_lesson_form'), 'go']]);
$st = ad_get('statut', ['publie', 'brouillon']); $cat = ad_get('categorie', array_keys(LESSON_CATEGORIES)); $rows = array_values(array_filter($lessons, static fn($l) => ($st === '' || $l['statut'] === $st) && ($cat === '' || $l['categorie'] === $cat)));
$rows = ad_search($rows, ad_get('q'), static fn($l) => $l['titre'] . ' ' . $l['auteur']); [$list, $page, $pages, $total] = ad_slice($rows); ?>
<section class="box">
  <?php ad_filter('admin_lessons', ['q' => ['Title or author', null], 'statut' => ['All states', ['publie' => 'Published', 'brouillon' => 'Draft']], 'categorie' => ['All topics', LESSON_CATEGORIES]], $total, 'lesson', 'lessons'); ?>
  <?php if (!$list): ad_empty('No lesson matches'); else: ?>
  <div class="tw"><table><thead><tr><th>Lesson</th><th>Topic</th><th>Level</th><th>Views</th><th>Quiz</th><th>State</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($list as $l): $id = (int) $l['id']; $on = $l['statut'] === 'publie'; $has = in_array($id, $quizLessons, true); ?><tr><td><strong><?= e($l['titre']) ?></strong><small>by <?= e($l['auteur']) ?></small></td><td><?= e(lesson_category_label($l['categorie'])) ?></td><td><?= e(lesson_level_label($l['niveau'])) ?></td><td class="num"><?= (int) $l['vues'] ?></td><td><?= ad_edit('admin_quiz_form', ['lesson_id' => $id], 'the quiz of ' . $l['titre'], $has ? 'Edit' : 'Add') ?></td><td><?= $on ? ad_tag('Published', 'ok') : ad_tag('Draft', 'wait') ?></td>
    <td class="acts"><?= ad_edit('lesson', ['id' => $id], $l['titre'], 'Read') ?><?= ad_edit('admin_lesson_form', ['id' => $id], $l['titre']) ?><?= ad_do('admin_lesson_status', $id, $on ? 'Unpublish' : 'Publish', ['about' => $l['titre'], 'fields' => ['statut' => $on ? 'brouillon' : 'publie']]) ?><?= ad_do('admin_lesson_delete', $id, 'Delete', ['about' => $l['titre'], 'danger' => true, 'confirm' => 'Delete “' . $l['titre'] . '”' . ($has ? ' and its quiz' : '') . '? This cannot be undone.']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php ad_pager($page, $pages); endif; ?>
</section>
<?php ad_close(); ?>
