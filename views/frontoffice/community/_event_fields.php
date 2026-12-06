<?php
/* attend : $event (?EventModel), $campaigns (array). Partagé front (organisateur) + back (admin). */
$val = fn(string $k, string $getter) => e($_POST[$k] ?? ($event ? ($event->$getter() ?? '') : ''));
$selCamp = (int) ($_POST['campaign_id'] ?? ($event ? $event->getCampaignId() : (int) get_str('campaign')));
$heureVal = e($_POST['heure'] ?? ($event ? substr($event->getHeure(), 0, 5) : ''));
?>
<label for="campaign_id">Campagne</label>
<select id="campaign_id" name="campaign_id">
  <option value="">Choisir…</option>
  <?php foreach ($campaigns as $c): ?>
    <option value="<?= (int) $c['id'] ?>" <?= $selCamp === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['titre']) ?> (<?= e(fmt_date($c['date_debut'])) ?> → <?= e(fmt_date($c['date_fin'])) ?>)</option>
  <?php endforeach; ?>
</select>
<label for="titre">Titre</label>
<input type="text" id="titre" name="titre" value="<?= $val('titre', 'getTitre') ?>" maxlength="150">
<label for="description">Description <small>(2000 caractères max.)</small></label>
<textarea id="description" name="description" rows="4" maxlength="2000"><?= $val('description', 'getDescription') ?></textarea>
<div class="row2">
  <div><label for="date_event">Date</label><input type="date" id="date_event" name="date_event" value="<?= $val('date_event', 'getDateEvent') ?>"></div>
  <div><label for="heure">Heure</label><input type="time" id="heure" name="heure" value="<?= $heureVal ?>"></div>
</div>
<div class="row2">
  <div><label for="lieu">Lieu</label><input type="text" id="lieu" name="lieu" value="<?= $val('lieu', 'getLieu') ?>" maxlength="150"></div>
  <div><label for="ville">Ville</label><input type="text" id="ville" name="ville" value="<?= $val('ville', 'getVille') ?>" maxlength="100"></div>
</div>
<label for="capacite">Capacité <small>(nombre de places)</small></label>
<input type="text" inputmode="numeric" id="capacite" name="capacite" value="<?= $val('capacite', 'getCapacite') ?>" maxlength="5">
