<?php $pageTitle=$lesson?'Edit a lesson':'Create a lesson'; $currentPage='academy'; ?>
<!DOCTYPE html><html lang="en"><head><?php $homeLook=true; $place='library'; require FRONT_INC.'head.php'; ?></head><body id="top" class="acct pl pl-library">
<?php require FRONT_INC.'public_nav.php'; ?>
<main class="edu edu-plain" id="main"><h1><?= e($pageTitle) ?></h1><?php render_errors($errors); ?>
<form method="post" enctype="multipart/form-data" class="card edu-form"><?= csrf_field() ?>
<label>Title <input name="titre" maxlength="150" required value="<?= e($_POST['titre']??$lesson['titre']??'') ?>"></label>
<label>Summary <textarea name="resume" maxlength="300" rows="2"><?= e($_POST['resume']??$lesson['resume']??'') ?></textarea></label>
<label>Lesson content <textarea name="contenu" rows="12" required><?= e($_POST['contenu']??$lesson['contenu']??'') ?></textarea></label>
<label>Level <select name="niveau"><?php foreach(LESSON_LEVELS as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($_POST['niveau']??$lesson['niveau']??'debutant')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
<label>Category <select name="categorie" required><?php foreach(LESSON_CATEGORIES as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($_POST['categorie']??$lesson['categorie']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
<label>YouTube video URL (optional) <input type="url" name="video_url" value="<?= e($_POST['video_url']??$lesson['video_url']??'') ?>" placeholder="https://youtu.be/..."></label>
<label>Lesson image (JPG, PNG or WEBP, 2 MB at most) <input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
<?php if(!empty($lesson['image'])): ?><p class="hint">Current image: <?= e($lesson['image']) ?>. Choose a new file to replace it.</p><?php endif; ?>
<p class="hint">The lesson is saved as a draft. An administrator must publish it before it goes live.</p>
<button class="btn btn-primary" type="submit">Save draft</button> <a href="index.php?action=lesson_mine">Cancel</a>
</form></main><?php require FRONT_INC.'public_footer.php'; require FRONT_INC.'scripts.php'; ?><script src="js/home-template.js?v=58"></script></body></html>
