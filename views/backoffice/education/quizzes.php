<?php $pageTitle='Gestion des quiz'; $currentPage='m5-quizzes'; ?>
<!DOCTYPE html><html lang="fr"><head><?php require BACK_INC.'head.php'; ?></head><body>
<?php require BACK_INC.'sidebar.php'; ?>
<div class="table-wrap"><table><thead><tr><th>Quiz</th><th>Leçon associée</th><th>Questions</th><th>Seuil</th><th>Action</th></tr></thead><tbody>
<?php foreach($quizzes as $q): ?><tr><td><?= e($q['titre']) ?></td><td><?= e($q['lesson_title']) ?></td><td><?= (int)$q['score_max'] ?></td><td><?= (int)$q['score_passage'] ?></td><td class="actions"><a class="btn btn-sm" href="index.php?action=quiz_form&amp;id=<?= (int)$q['id'] ?>">Modifier</a><form method="post" action="index.php?action=admin_quiz_delete" class="inline" data-confirm="Supprimer ce quiz ?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$q['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Supprimer</button></form></td></tr><?php endforeach; ?>
<?php if(!$quizzes): ?><tr><td colspan="5">Aucun quiz créé.</td></tr><?php endif; ?>
</tbody></table></div>
<?php require BACK_INC.'footer.php'; ?><script src="js/main.js"></script></body></html>
