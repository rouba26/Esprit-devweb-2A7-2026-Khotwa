<?php
$pageTitle = 'Book an appointment';
$currentPage = 'medical_network';
$homeLook = true;
$place = 'medical';

$debut = strtotime($professional['horaire_debut']);
$fin = strtotime($professional['horaire_fin']);
$creneaux = [];

if ($debut !== false && $fin !== false) {
    $debut = (int) (ceil($debut / 1800) * 1800);

    for ($heure = $debut; $heure + 1800 <= $fin; $heure += 1800) {
        $creneaux[] = date('H:i', $heure);
    }
}

$days = (new SmartHealthModel())->days((int) $professional['id']);
$picked = is_string($_GET['day'] ?? null) && !empty($days[$_GET['day']]['free']) ? $_GET['day'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php require_once FRONT_INC . 'head.php'; ?>
</head>
<body id="top" class="acct pl pl-reception">
<?php require_once FRONT_INC . 'public_nav.php'; ?>

<main class="mn mn-book kh-medical" id="main">
  <?php render_flashes(); ?>
  <a class="or-link" href="index.php?action=professional_details&amp;id=<?= (int) $professional['id'] ?>">Back to the profile</a>

  <div class="md-counter">
    <aside class="md-desk">
      <div class="md-cal" aria-hidden="true"><span data-cal-month>Your</span><strong data-cal-day>day</strong><small data-cal-week>Pick one</small></div>
      <div class="md-plate"><img src="<?= e(avatar_url($professional['photo'])) ?>" alt=""><span><strong><?= e($professional['username']) ?></strong><small><?= e(speciality_label($professional['specialite'] ?? '')) ?></small></span></div>
      <ol class="md-after">
        <li>You send your request.</li>
        <li>The professional confirms it.</li>
        <li>You find it in My appointments.</li>
      </ol>
    </aside>

    <section class="md-form">
      <h1>Book an appointment</h1>
      <p class="mn-lead">A first meeting lasts 30 minutes. Pick a day and the free times appear.</p>

      <form id="appointmentForm" method="POST" action="index.php?action=appointment_create" novalidate data-booking data-with="<?= e($professional['username']) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="professional_id" value="<?= (int) $professional['id'] ?>">

        <fieldset class="mn-field">
          <legend>Day</legend>
          <div class="md-days" data-days>
            <?php foreach ($days as $day => $d): $t = strtotime($day); ?>
              <button type="button" data-day="<?= e($day) ?>"<?= $d['free'] ? '' : ' disabled' ?> aria-pressed="false" aria-label="<?= e(date('l j F', $t) . ', ' . ($d['free'] ? $d['free'] . ' free times' : ($d['off'] ? 'closed' : 'full'))) ?>"><span><?= e(date('D', $t)) ?></span><strong><?= e(date('j', $t)) ?></strong><small><?= $d['free'] ? $d['free'] . ' free' : ($d['off'] ? 'closed' : 'full') ?></small></button>
            <?php endforeach; ?>
          </div>
          <label class="md-other" for="date_rdv">Another date <input type="date" id="date_rdv" name="date_rdv" min="<?= date('Y-m-d') ?>" value="<?= e($picked) ?>"></label>
          <small id="dateError" class="mn-error" role="alert"></small>
        </fieldset>

        <div class="mn-field">
          <label for="heure">Time</label>
          <select id="heure" name="heure">
            <option value="">Choose a time slot</option>
            <?php foreach ($creneaux as $creneau): ?>
              <option value="<?= e($creneau) ?>"><?= e($creneau) ?></option>
            <?php endforeach; ?>
          </select>
          <div id="smart-slots" class="smart-slots" aria-live="polite"></div>
          <small id="heureError" class="mn-error" role="alert"></small>
        </div>

        <div class="mn-field">
          <label for="mode">Where</label>
          <select id="mode" name="mode">
            <option value="">Choose a type</option>
            <option value="presentiel">In person, at the practice</option>
            <option value="en_ligne">Online, by video call</option>
          </select>
          <div class="md-modes" data-modes hidden>
            <button type="button" data-mode="presentiel" aria-pressed="false">In person, at the practice</button>
            <button type="button" data-mode="en_ligne" aria-pressed="false">Online, by video call</button>
          </div>
          <small id="modeError" class="mn-error" role="alert"></small>
        </div>

        <div class="mn-field">
          <label for="motif">What would you like to talk about? <span>(optional)</span></label>
          <textarea id="motif" name="motif" rows="4" maxlength="500" placeholder="A few words to help the professional prepare"></textarea>
          <div class="md-help" data-phrases hidden>
            <p>Not sure what to write? Tap a sentence to add it.</p>
            <button type="button">I would like to know how a first meeting goes.</button>
            <button type="button">I find it hard to talk about this.</button>
            <button type="button">I am worried about someone close to me.</button>
            <button type="button">I take medication and I have questions about it.</button>
            <button type="button">I would like to come with someone I trust.</button>
          </div>
          <small id="motifError" class="mn-error" role="alert"></small>
        </div>

        <p class="or-hand md-sum" data-summary aria-live="polite"></p>
        <div class="mn-form-actions">
          <button type="submit" class="btn btn-primary">Send my request</button>
          <a class="or-link" href="index.php?action=medical_network">Cancel</a>
        </div>
      </form>
    </section>
  </div>
</main>

<?php require_once FRONT_INC . 'public_footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
<script src="js/home-template.js?v=58"></script>
<script src="js/medical-network.js"></script><script src="<?= so_asset('js/khotwa-places.js') ?>"></script>
</body>
</html>
