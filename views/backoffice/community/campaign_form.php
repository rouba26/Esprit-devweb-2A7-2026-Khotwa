<?php /* Attend : $campaign (null for a new one), $errors */
ad_open($campaign ? 'Edit “' . $campaign->getTitre() . '”' : 'Add a campaign', 'Planned, ongoing or finished: the state follows the dates.', [], ['Campaigns', ad_url('admin_campaigns')]);
$v = static fn(string $k, string $g): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : ($campaign ? (string) $campaign->$g() : ''); ?>
<div class="box fm"><?php render_errors($errors ?? []); ?>
  <form method="post" enctype="multipart/form-data" data-m6 data-keep novalidate action="<?= $campaign ? ad_url('admin_campaign_edit', ['id' => $campaign->getId()]) : ad_url('admin_campaign_create') ?>"><?= csrf_field() ?>
    <div><label for="titre">Title</label><input id="titre" name="titre" value="<?= e($v('titre', 'getTitre')) ?>" maxlength="150"></div>
    <div><label for="description">Description</label><textarea id="description" name="description" rows="5" maxlength="2000"><?= e($v('description', 'getDescription')) ?></textarea></div>
    <div class="g"><div><label for="date_debut">Starts on</label><input type="date" id="date_debut" name="date_debut" value="<?= e($v('date_debut', 'getDateDebut')) ?>"></div><div><label for="date_fin">Ends on</label><input type="date" id="date_fin" name="date_fin" value="<?= e($v('date_fin', 'getDateFin')) ?>"></div>
      <div><label for="support_goal">Supporters hoped for</label><input inputmode="numeric" id="support_goal" name="support_goal" value="<?= e($v('support_goal', 'getSupportGoal') ?: '100') ?>" maxlength="6"></div></div>
    <div><label for="image">Picture <small>optional; JPG, PNG or WEBP, 2 MB at most</small></label><input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"></div>
    <?php if ($campaign && $campaign->getImage()): ?><div><img src="<?= e(upload_url($campaign->getImage())) ?>" alt="Current picture" style="max-height:110px;border-radius:8px"><label class="ck"><input type="checkbox" name="remove_image" value="1"> Remove this picture</label></div><?php endif; ?>
    <div class="fm-end"><button class="btn btn-go" type="submit"><?= $campaign ? 'Save' : 'Add the campaign' ?></button><a class="btn" href="<?= ad_url('admin_campaigns') ?>">Cancel</a></div>
  </form></div>
<?php ad_close(['js/community.js']); ?>
