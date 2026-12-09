<?php $pageTitle=$lesson?'Modifier une leçon':'Créer une leçon'; $currentPage='academy'; ?>
<!DOCTYPE html><html lang="fr"><head><?php require FRONT_INC.'head.php'; ?></head><body id="top">
<?php require FRONT_INC.'spinner.php'; require FRONT_INC.'navbar.php'; ?>
<main class="page container"><h1><?= e($pageTitle) ?></h1><?php render_errors($errors); ?>
<form method="post" enctype="multipart/form-data" class="card edu-form"><?= csrf_field() ?>
<label>Titre <input name="titre" maxlength="150" required value="<?= e($_POST['titre']??$lesson['titre']??'') ?>"></label>
<label>Résumé <textarea name="resume" maxlength="300" rows="2"><?= e($_POST['resume']??$lesson['resume']??'') ?></textarea></label>
<label>Contenu de la leçon <textarea name="contenu" rows="12" required><?= e($_POST['contenu']??$lesson['contenu']??'') ?></textarea></label>
<label>Niveau <select name="niveau"><?php foreach(['debutant'=>'Débutant','intermediaire'=>'Intermédiaire','avance'=>'Avancé'] as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($_POST['niveau']??$lesson['niveau']??'debutant')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
<label>Catégorie <select name="categorie" required><?php foreach(['alcool'=>'Alcool','drogues'=>'Drogues','tabac'=>'Tabac','sante_mentale'=>'Santé mentale','proches'=>'Aider un proche'] as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($_POST['categorie']??$lesson['categorie']??'')===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
<label>URL vidéo YouTube (facultatif) <input type="url" name="video_url" value="<?= e($_POST['video_url']??$lesson['video_url']??'') ?>" placeholder="https://youtu.be/..."></label>
<label>Image de la leçon (JPG, PNG ou WEBP · 2 Mo max.) <input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
<?php if(!empty($lesson['image'])): ?><p class="hint">Image actuelle : <?= e($lesson['image']) ?>. Choisis un nouveau fichier pour la remplacer.</p><?php endif; ?>
<p class="hint">La leçon est enregistrée en brouillon. L’administrateur doit la publier avant sa mise en ligne.</p>
<button class="btn btn-primary" type="submit">Enregistrer le brouillon</button> <a href="index.php?action=lesson_mine">Annuler</a>
</form></main><?php require FRONT_INC.'footer.php'; ?><script src="js/main.js"></script></body></html>
