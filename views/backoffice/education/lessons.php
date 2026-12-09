<?php $pageTitle='Gestion des leçons'; $currentPage='m5-lessons'; ?>
<!DOCTYPE html><html lang="fr"><head><?php require BACK_INC.'head.php'; ?></head><body>
<?php require BACK_INC.'sidebar.php'; ?>
<?php render_flashes(); ?>
<p><a class="btn btn-primary" href="index.php?action=lesson_form">+ Créer une leçon</a></p>
<div class="stats-grid">
  <div class="stat-card"><div class="label">Leçons</div><div class="value"><?= (int)$stats['total'] ?></div></div>
  <div class="stat-card"><div class="label">Publiées</div><div class="value"><?= (int)$stats['published'] ?></div></div>
  <div class="stat-card"><div class="label">Vues cumulées</div><div class="value"><?= (int)$stats['views'] ?></div></div>
  <div class="stat-card"><div class="label">Quiz</div><div class="value"><?= (int)$stats['quizzes'] ?></div></div>
</div>
<div class="two-col">
<div class="card panel"><h2>Leçons les plus lues</h2><ul><?php foreach($stats['top'] as $top): ?><li><?= e($top['titre']) ?> — <?= (int)$top['vues'] ?> vues</li><?php endforeach; ?></ul></div>
<div class="card panel"><h2>Leçons par catégorie</h2><ul><?php foreach($stats['categories'] as $cat): ?><li><?= e($cat['categorie']) ?> — <?= (int)$cat['total'] ?></li><?php endforeach; ?></ul></div>
</div>
<div class="table-wrap"><table><thead><tr><th>Leçon</th><th>Auteur</th><th>Catégorie</th><th>Niveau</th><th>Vues</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
<?php foreach($lessons as $l): ?><tr><td><?= e($l['titre']) ?></td><td><?= e($l['auteur']) ?></td><td><?= e($l['categorie']) ?></td><td><?= e($l['niveau']) ?></td><td><?= (int)$l['vues'] ?></td><td><?= e($l['statut']) ?></td><td class="actions">
<a class="btn btn-sm" href="index.php?action=lesson_form&amp;id=<?= (int)$l['id'] ?>">Modifier</a><a class="btn btn-sm btn-ghost" href="index.php?action=quiz_form&amp;lesson_id=<?= (int)$l['id'] ?>">Quiz</a>
<form method="post" action="index.php?action=admin_lesson_status" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><input type="hidden" name="statut" value="<?= $l['statut']==='publie'?'brouillon':'publie' ?>"><button class="btn btn-sm" type="submit"><?= $l['statut']==='publie'?'Dépublier':'Publier' ?></button></form>
<form method="post" action="index.php?action=admin_lesson_delete" class="inline" data-confirm="Supprimer cette leçon et son quiz ?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Supprimer</button></form>
</td></tr><?php endforeach; ?>
<?php if(!$lessons): ?><tr><td colspan="7">Aucune leçon pour le moment.</td></tr><?php endif; ?>
</tbody></table></div>
<?php require BACK_INC.'footer.php'; ?><script src="js/main.js"></script></body></html>
