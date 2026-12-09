<?php $pageTitle='Mes leçons'; $currentPage='academy'; ?>
<!DOCTYPE html><html lang="fr"><head><?php require FRONT_INC.'head.php'; ?></head><body id="top">
<?php require FRONT_INC.'spinner.php'; require FRONT_INC.'navbar.php'; ?>
<main class="page container"><section class="section-sm"><h1>Mes leçons</h1><p class="hint">Tes leçons et leurs statuts de publication.</p><a class="btn btn-primary" href="index.php?action=lesson_form">+ Créer une leçon</a></section>
<?php render_flashes(); ?>
<div class="table-wrap"><table><thead><tr><th>Titre</th><th>Catégorie</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
<?php foreach($lessons as $l): ?><tr><td><?= e($l['titre']) ?></td><td><?= e($l['categorie']) ?></td><td><?= e($l['statut']) ?></td><td>
<a href="index.php?action=lesson_form&amp;id=<?= (int)$l['id'] ?>">Modifier</a> ·
<a href="index.php?action=quiz_form&amp;lesson_id=<?= (int)$l['id'] ?>"><?= !empty($l['quiz_id'])?'Modifier le quiz':'Créer le quiz' ?></a>
<?php if(!empty($l['quiz_id'])): ?><form method="post" action="index.php?action=quiz_delete" class="inline-form" data-confirm="Supprimer ce quiz ?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['quiz_id'] ?>"><button class="link-button" type="submit">Supprimer le quiz</button></form><?php endif; ?>
<form method="post" action="index.php?action=lesson_delete" class="inline-form" data-confirm="Supprimer cette leçon et son quiz ?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><button class="link-button" type="submit">Supprimer</button></form>
</td></tr><?php endforeach; ?>
<?php if(!$lessons): ?><tr><td colspan="4">Tu n’as pas encore créé de leçon.</td></tr><?php endif; ?>
</tbody></table></div></main>
<?php require FRONT_INC.'footer.php'; ?><script src="js/main.js"></script>
</body></html>
