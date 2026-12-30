<?php
/* attend : $event (?EventModel), $campaigns (array). Partagé front (organisateur, anglais) + back (admin, $fieldsFr = true). */
$t = fn(string $en, string $fr) => !empty($fieldsFr) ? $fr : $en;
$val = fn(string $k, string $getter) => e($_POST[$k] ?? ($event ? ($event->$getter() ?? '') : ''));
$selCamp = (int) ($_POST['campaign_id'] ?? ($event ? $event->getCampaignId() : (int) get_str('campaign')));
$heureVal = e($_POST['heure'] ?? ($event ? substr($event->getHeure(), 0, 5) : ''));
$fmt = $_POST['format'] ?? ($event ? $event->getFormat() : 'in_person');
?>
<label for="campaign_id"><?= $t('Campaign', 'Campagne') ?></label>
<select id="campaign_id" name="campaign_id">
  <option value=""><?= $t('Choose…', 'Choisir…') ?></option>
  <?php foreach ($campaigns as $c): ?>
    <option value="<?= (int) $c['id'] ?>" <?= $selCamp === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['titre']) ?> (<?= e(fmt_date($c['date_debut'])) ?> → <?= e(fmt_date($c['date_fin'])) ?>)</option>
  <?php endforeach; ?>
</select>
<label for="titre"><?= $t('Title', 'Titre') ?></label>
<input type="text" id="titre" name="titre" value="<?= $val('titre', 'getTitre') ?>" maxlength="150">
<label for="description">Description <small><?= $t('(2000 characters max.)', '(2000 caractères max.)') ?></small></label>
<textarea id="description" name="description" rows="4" maxlength="2000"><?= $val('description', 'getDescription') ?></textarea>
<fieldset class="format-choice">
  <legend><?= $t('Format', 'Format') ?></legend>
  <label class="check"><input type="radio" name="format" value="in_person" <?= $fmt !== 'online' ? 'checked' : '' ?>> <?= $t('In person', 'En présentiel') ?></label>
  <label class="check"><input type="radio" name="format" value="online" <?= $fmt === 'online' ? 'checked' : '' ?>> <?= $t('Online', 'En ligne') ?></label>
</fieldset>
<div class="row2">
  <div><label for="date_event"><?= $t('Date', 'Date') ?></label><input type="date" id="date_event" name="date_event" value="<?= $val('date_event', 'getDateEvent') ?>"></div>
  <div><label for="heure"><?= $t('Time', 'Heure') ?></label><input type="time" id="heure" name="heure" value="<?= $heureVal ?>"></div>
</div>
<div class="row2">
  <div><label for="lieu"><?= $t('Venue, or how to join if online', 'Lieu, ou comment rejoindre si en ligne') ?></label><input type="text" id="lieu" name="lieu" value="<?= $val('lieu', 'getLieu') ?>" maxlength="150"></div>
  <div><label for="ville"><?= $t('City (leave empty if online)', 'Ville (vide si en ligne)') ?></label><input type="text" id="ville" name="ville" value="<?= $val('ville', 'getVille') ?>" maxlength="100"></div>
</div>
<label for="capacite"><?= $t('Capacity', 'Capacité') ?> <small><?= $t('(number of spots)', '(nombre de places)') ?></small></label>
<input type="text" inputmode="numeric" id="capacite" name="capacite" value="<?= $val('capacite', 'getCapacite') ?>" maxlength="5">
