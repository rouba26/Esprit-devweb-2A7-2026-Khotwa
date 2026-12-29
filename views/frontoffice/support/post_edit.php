<?php
$pageTitle = 'Edit my message';
$supTab = 'mine';
require __DIR__ . '/_top.php';
$anon = $_POST ? !empty($_POST['anonyme']) : (bool) $post->getAnonyme();
$myName = (string) ($_SESSION['username'] ?? '');
?>
<a class="or-link" href="index.php?action=support_group&amp;id=<?= $group->getId() ?>"><?= e($group->getNom()) ?></a>
<h1>Change my message</h1>
<?php render_errors($errors ?? []); ?>
<form class="sup-pad sup-narrow" method="post" action="index.php?action=post_edit&amp;id=<?= $post->getId() ?>" data-sp-validate data-anon-form>
  <?= csrf_field() ?>
  <label for="contenu">My message</label>
  <textarea id="contenu" name="contenu" rows="7" maxlength="1000" data-count><?= e($_POST['contenu'] ?? (string) $post->getContenu()) ?></textarea>
  <label class="sup-switch"><input type="checkbox" name="anonyme" value="1" <?= $anon ? 'checked' : '' ?> data-anon-toggle><span class="sup-switch-ui" aria-hidden="true"></span><span>Stay anonymous</span></label>
  <p class="sup-as" data-anon-preview data-name="<?= e($myName) ?>">Signed <strong><?= $anon ? 'Anonymous member' : e($myName) ?></strong></p>
  <div class="or-acts"><button class="btn btn-primary" type="submit">Save</button><a class="or-link" href="index.php?action=support_group&amp;id=<?= $group->getId() ?>">Cancel</a></div>
</form>
<?php require __DIR__ . '/_bottom.php'; ?>
