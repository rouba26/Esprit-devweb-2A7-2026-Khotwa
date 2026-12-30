<?php
$editing = $campaign !== null;
$pageTitle = $editing ? 'Edit a campaign' : 'New campaign';
$comTab = 'organise';
$comScripts = ['js/community.js'];
require __DIR__ . '/_top.php';
$v = fn(string $k, string $g) => e($_POST[$k] ?? ($campaign ? ($campaign->$g() ?? '') : ''));
?>
<section class="com-form-card">
  <a class="or-link" href="index.php?action=manage_campaigns">Manage campaigns</a>
  <h1><?= e($pageTitle) ?></h1>
  <?php render_errors($errors ?? []); ?>
  <form method="post" class="com-form" enctype="multipart/form-data" action="index.php?action=<?= $editing ? 'campaign_edit&amp;id=' . $campaign->getId() : 'campaign_create' ?>" data-m6 novalidate>
    <?= csrf_field() ?>
    <label for="titre">Title</label>
    <input type="text" id="titre" name="titre" value="<?= $v('titre', 'getTitre') ?>" maxlength="150">
    <label for="description">Description</label>
    <textarea id="description" name="description" rows="4" maxlength="2000"><?= $v('description', 'getDescription') ?></textarea>
    <div class="row2">
      <div><label for="date_debut">Start date</label><input type="date" id="date_debut" name="date_debut" value="<?= $v('date_debut', 'getDateDebut') ?>"></div>
      <div><label for="date_fin">End date</label><input type="date" id="date_fin" name="date_fin" value="<?= $v('date_fin', 'getDateFin') ?>"></div>
    </div>
    <label for="support_goal">Supporter goal <small>(shown as a progress bar)</small></label>
    <input type="text" inputmode="numeric" id="support_goal" name="support_goal" value="<?= $v('support_goal', 'getSupportGoal') ?: 100 ?>" maxlength="6">
    <label for="image">Image <small>(JPG, PNG or WEBP, 2 MB max, optional)</small></label>
    <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
    <?php if ($editing && $campaign->getImage()): ?>
      <img src="<?= e(upload_url($campaign->getImage())) ?>" alt="" class="com-form-img">
      <label class="check"><input type="checkbox" name="remove_image" value="1"> Remove the image</label>
    <?php endif; ?>
    <p class="com-hint">The status (coming up, ongoing, finished) follows the dates.</p>
    <button class="btn btn-primary" type="submit"><?= $editing ? 'Save the changes' : 'Create the campaign' ?></button>
  </form>
</section>
<?php require __DIR__ . '/_bottom.php'; ?>
