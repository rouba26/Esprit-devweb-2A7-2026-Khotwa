<?php /* Attend : $lesson (null for a new one), $errors */
ad_open($lesson ? 'Edit a lesson' : 'Add a lesson', $lesson ? $lesson['titre'] : '', [], ['Lessons', ad_url('admin_lessons')]);
$v = static fn(string $k, string $d = ''): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : (string) ($lesson[$k] ?? $d); $pub = $_POST ? !empty($_POST['publish']) : ($lesson && $lesson['statut'] === 'publie'); ?>
<div class="box fm"><?php render_errors($errors); ?>
  <form method="post" enctype="multipart/form-data" data-keep action="<?= ad_url('admin_lesson_form', $lesson ? ['id' => $lesson['id']] : []) ?>"><?= csrf_field() ?>
    <div><label for="titre">Title</label><input id="titre" name="titre" maxlength="150" required value="<?= e($v('titre')) ?>"></div>
    <div><label for="resume">Summary <small>300 characters at most</small></label><textarea id="resume" name="resume" maxlength="300" rows="2"><?= e($v('resume')) ?></textarea></div>
    <div><label for="contenu">Lesson</label><textarea id="contenu" name="contenu" rows="16" maxlength="50000" required><?= e($v('contenu')) ?></textarea></div>
    <div class="g"><div><label for="categorie">Topic</label><select id="categorie" name="categorie" required><?= ad_options(LESSON_CATEGORIES, $v('categorie')) ?></select></div><div><label for="niveau">Level</label><select id="niveau" name="niveau"><?= ad_options(LESSON_LEVELS, $v('niveau', 'debutant')) ?></select></div></div>
    <div><label for="video_url">YouTube video <small>optional link</small></label><input type="url" id="video_url" name="video_url" value="<?= e($v('video_url')) ?>" placeholder="https://youtu.be/"></div>
    <div><label for="image">Picture <small>optional; JPG, PNG or WEBP, 2 MB at most</small></label><input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"></div>
    <?php if (!empty($lesson['image'])): ?><p class="hint">This lesson already has a picture. Choose a file only to replace it.</p><?php endif; ?>
    <label class="ck"><input type="checkbox" name="publish" value="1"<?= $pub ? ' checked' : '' ?>> Members can read it as soon as it is saved</label>
    <div class="fm-end"><button class="btn btn-go" type="submit"><?= $lesson ? 'Save' : 'Add the lesson' ?></button><a class="btn" href="<?= ad_url('admin_lessons') ?>">Cancel</a></div>
  </form></div>
<?php ad_close(); ?>
