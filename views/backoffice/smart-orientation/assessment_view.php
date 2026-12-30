<?php /* Attend : $a, $answers, $patterns */
ad_open('Assessment of ' . $a['username'], 'Read only: only the member can change their answers.', [], ['Assessments', ad_url('admin_so_assessments')]);
$who = json_decode((string) ($a['profil'] ?? ''), true) ?: []; $about = array_filter([SO_SEXES[$who['sexe'] ?? ''] ?? '', !empty($who['age']) ? (int) $who['age'] . ' years old' : '']);
$tone = ['faible' => 'ok', 'modere' => 'wait', 'eleve' => 'off']; ?>
<div class="two">
  <section class="box"><h2>Result</h2><dl class="facts"><dt>Date</dt><dd><?= ad_day($a['created_at'], true) ?></dd><dt>Kind</dt><dd><?= so_cat($a['categorie']) ?></dd><dt>Score</dt><dd><?= so_pct($a['pourcentage']) ?> (<?= ad_num($a['score']) ?> of <?= ad_num($a['score_max']) ?> points)</dd><dt>Level</dt><dd><?= ad_tag(SO_NIVEAUX[$a['niveau']] ?? $a['niveau'], $tone[$a['niveau']] ?? 'info') ?><?= $a['alerte'] ? ' signal raised' : '' ?></dd></dl></section>
  <section class="box"><h2>Person</h2><dl class="facts"><dt>Username</dt><dd><?= e($a['username']) ?></dd><dt>Email</dt><dd><?= e($a['email']) ?></dd><dt>About</dt><dd><?= $about ? e(implode(', ', $about)) : '<span class="none">not given</span>' ?></dd><dt>Patterns</dt><dd><?= $patterns ? e(implode(', ', array_map(static fn($p) => $p['pattern_nom'] . ' (' . ad_num($p['score_correspondance']) . '%)', $patterns))) : '<span class="none">none recognised</span>' ?></dd></dl></section>
</div>
<section class="box"><div class="box-h"><h2><?= count($answers) ?> answers</h2><?= ad_do('admin_so_assessment_delete', (int) $a['id'], 'Delete this assessment', ['danger' => true, 'confirm' => 'Delete this assessment and all its answers? This cannot be undone.']) ?></div>
  <div class="tw"><table><thead><tr><th>Question</th><th>Answer</th><th>Measures</th><th>Weight</th><th>Points</th></tr></thead><tbody>
  <?php foreach ($answers as $x): ?><tr><td><?= e($x['question_texte']) ?><?php if (!$x['question_active']): ?><small>this question is now off</small><?php endif; ?></td><td><strong><?= e($x['reponse_label']) ?></strong></td><td><?= so_dim($x['dimension']) ?><small><?= so_cat($x['categorie']) ?></small></td><td class="num"><?= ad_num($x['coefficient']) ?></td><td class="num"><?= ad_num($x['points']) ?></td></tr><?php endforeach; ?></tbody></table></div>
</section>
<?php ad_close(); ?>
