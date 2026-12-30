<?php $pageTitle='My lessons'; $currentPage='academy'; ?>
<!DOCTYPE html><html lang="en"><head><?php $homeLook=true; $place='library'; require FRONT_INC.'head.php'; ?></head><body id="top" class="acct pl pl-library">
<?php require FRONT_INC.'public_nav.php'; ?>
<main class="edu edu-plain" id="main"><section class="lb-hall-s"><h1>Books I write</h1><p class="mn-lead">A lesson is on the shelves once the administrator publishes it.</p><a class="btn btn-primary" href="index.php?action=lesson_form">Write a lesson</a></section>
<?php render_flashes(); ?>
<div class="table-wrap"><table><thead><tr><th>Title</th><th>Category</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach($lessons as $l): ?><tr><td><?= e($l['titre']) ?></td><td><?= e(lesson_category_label($l['categorie'])) ?></td><td><?= e(lesson_status_label($l['statut'])) ?></td><td>
<a href="index.php?action=lesson_form&amp;id=<?= (int)$l['id'] ?>">Edit</a>
<a href="index.php?action=quiz_form&amp;lesson_id=<?= (int)$l['id'] ?>"><?= !empty($l['quiz_id'])?'Edit the quiz':'Create the quiz' ?></a>
<?php if(!empty($l['quiz_id'])): ?><form method="post" action="index.php?action=quiz_delete" class="inline-form" data-confirm="Delete this quiz?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['quiz_id'] ?>"><button class="link-button" type="submit">Delete the quiz</button></form><?php endif; ?>
<form method="post" action="index.php?action=lesson_delete" class="inline-form" data-confirm="Delete this lesson and its quiz?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><button class="link-button" type="submit">Delete</button></form>
</td></tr><?php endforeach; ?>
<?php if(!$lessons): ?><tr><td colspan="4">You haven't created a lesson yet.</td></tr><?php endif; ?>
</tbody></table></div></main>
<?php require FRONT_INC.'public_footer.php'; require FRONT_INC.'scripts.php'; ?><script src="js/home-template.js?v=58"></script>
</body></html>
