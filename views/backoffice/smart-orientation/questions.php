<?php /* Attend : $rows [q => QuestionModel, condition_texte] */
ad_open('Questions', 'What the self-assessment asks. A question that already has answers can be turned off, not deleted, so past results stay complete.', [['Add a question', ad_url('admin_so_question_form'), 'go']]);
$rows = ad_search($rows, ad_get('q'), static fn($r) => $r['q']->getTexte() . ' ' . $r['q']->getCode()); [$list, $page, $pages, $total] = ad_slice($rows, 25); ?>
<section class="box">
  <?php ad_filter('admin_so_questions', ['q' => ['Words in the question', null], 'categorie' => ['All topics', SO_CATEGORIES], 'etat' => ['All states', ['actif' => 'In use', 'inactif' => 'Off']]], $total, 'question', 'questions'); ?>
  <?php if (!$list): ad_empty('No question matches'); else: ?>
  <div class="tw"><table><thead><tr><th>Question</th><th>Topic</th><th>Measures</th><th>Asked</th><th>Weight</th><th>Answers</th><th>State</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($list as $r): $q = $r['q']; $about = mb_strimwidth($q->getTexte(), 0, 60, '…'); $op = ['>=' => 'at least', '<=' => 'at most', '=' => 'exactly'][$q->getConditionOperateur()] ?? ''; ?>
    <tr><td><strong><?= e($q->getTexte()) ?></strong><small>Position <?= $q->getOrdre() ?>, <?= count($q->getOptions()) ?> possible answers</small><?php if ($r['condition_texte']): ?><small>Only if “<?= e(mb_strimwidth($r['condition_texte'], 0, 60, '…')) ?>” scores <?= $op ?> <?= (int) $q->getConditionValeur() ?></small><?php endif; ?></td>
      <td><?= so_cat($q->getCategorie()) ?></td><td><?= so_dim($q->getDimension()) ?></td><td><?= $q->getNiveau() === 'depistage' ? 'Always' : 'If it helps' ?></td><td class="num"><?= ad_num($q->getCoefficient()) ?></td><td class="num"><?= $q->getUsage() ?></td>
      <td><?= $q->getActif() ? ad_tag('In use', 'ok') : ad_tag('Off', 'off') ?></td>
      <td class="acts"><?= ad_edit('admin_so_question_form', ['id' => $q->getId()], $about) ?><?= ad_do('admin_so_question_toggle', $q->getId(), $q->getActif() ? 'Turn off' : 'Turn on', ['about' => $about]) ?><?php if ($q->getUsage() === 0): ?><?= ad_do('admin_so_question_delete', $q->getId(), 'Delete', ['about' => $about, 'danger' => true, 'confirm' => 'Delete the question “' . $about . '”? This cannot be undone.']) ?><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div><?php ad_pager($page, $pages); endif; ?>
</section>
<?php ad_close(); ?>
