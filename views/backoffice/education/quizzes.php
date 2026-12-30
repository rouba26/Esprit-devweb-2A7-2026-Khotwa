<?php /* Attend : $quizzes */
ad_open('Quizzes and games', 'Each lesson can have one quiz, or one game.', [['Add a quiz or a game', ad_url('admin_quiz_form'), 'go']]); $games = ['questions' => 'Quiz', 'chess' => 'Chess', 'memory' => 'Memory match', 'connect4' => 'Connect four'];
$kind = ad_get('kind', array_keys($games)); $rows = array_values(array_filter($quizzes, static fn($q) => $kind === '' || ($q['game_type'] ?? 'questions') === $kind)); $rows = ad_search($rows, ad_get('q'), static fn($q) => $q['titre'] . ' ' . $q['lesson_title']); [$list, $page, $pages, $total] = ad_slice($rows); ?>
<section class="box">
  <?php ad_filter('admin_quizzes', ['q' => ['Quiz or lesson', null], 'kind' => ['Quizzes and games', $games]], $total, 'result', 'results'); ?>
  <?php if (!$list): ad_empty($quizzes ? 'Nothing matches' : 'No quiz yet', $quizzes ? '' : 'Add one to a lesson.'); else: ?>
  <div class="tw"><table><thead><tr><th>Title</th><th>Lesson</th><th>Kind</th><th>Questions</th><th>To pass</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($list as $q): $t = $q['game_type'] ?? 'questions'; $isQ = $t === 'questions'; ?><tr><td><strong><?= e($q['titre']) ?></strong></td><td><?= e($q['lesson_title']) ?></td><td><?= e($games[$t] ?? $t) ?></td><td class="num"><?= $isQ ? (int) $q['score_max'] : '<span class="none">none</span>' ?></td><td class="nw"><?= $isQ ? (int) $q['score_passage'] . ' right answers' : '<span class="none">nothing</span>' ?></td>
    <td class="acts"><?= ad_edit('quiz_take', ['id' => $q['id']], $q['titre'], 'Try it') ?><?= ad_edit('admin_quiz_form', ['id' => $q['id']], $q['titre']) ?><?= ad_do('admin_quiz_delete', (int) $q['id'], 'Delete', ['about' => $q['titre'], 'danger' => true, 'confirm' => 'Delete “' . $q['titre'] . '” and the attempts of members? The lesson stays.']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php ad_pager($page, $pages); endif; ?>
</section>
<?php ad_close(); ?>
