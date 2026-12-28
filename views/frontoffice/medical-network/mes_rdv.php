<?php
$pageTitle = 'My appointments';
$currentPage = 'medical_network';
$homeLook = true;
$place = 'medical';

$statuts = [
    'en_attente' => 'Waiting for confirmation',
    'confirme' => 'Confirmed',
    'refuse' => 'Declined',
    'annule' => 'Cancelled',
    'termine' => 'Completed'
];
$now = new DateTime();
$coming = 0; $waiting = 0; $next = null;
foreach ($appointments as $a) {
    $when = new DateTime($a['date_rdv'] . ' ' . $a['heure']);
    if ($a['statut'] === 'confirme' && $when > $now) { $coming++; $next = $a; }   // the list goes from the latest to the soonest
    if ($a['statut'] === 'en_attente') { $waiting++; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php require_once FRONT_INC . 'head.php'; ?><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css"><link rel="stylesheet" href="css/medical-tools.css">
</head>
<body id="top" class="acct pl pl-reception">
<?php require_once FRONT_INC . 'public_nav.php'; ?>

<main class="mn mn-rdv kh-medical" id="main">
  <?php render_flashes(); ?>

  <section class="mn-rdv-hero">
    <?php $nextAt = $next ? new DateTime($next['date_rdv'] . ' ' . $next['heure']) : null; $shown = $nextAt ?? $now; ?>
    <div class="md-cal" aria-hidden="true"><span><?= e($shown->format('F')) ?></span><strong><?= e($shown->format('j')) ?></strong><small><?= e($nextAt ? $nextAt->format('l, H:i') : 'Today') ?></small></div>
    <div>
      <h1>My appointments</h1>
      <?php if ($next): $gap = (int) (new DateTime($now->format('Y-m-d')))->diff(new DateTime($next['date_rdv']))->days; ?>
        <p class="mn-lead">Your next appointment is with <strong><?= e($next['professional_name']) ?></strong>, <?= $gap === 0 ? 'today' : ($gap === 1 ? 'tomorrow' : 'in ' . $gap . ' days') ?> at <?= e($nextAt->format('H:i')) ?>, <?= $next['mode'] === 'en_ligne' ? 'online' : 'at the practice' ?>.</p>
      <?php else: ?>
        <p class="mn-lead">Nothing confirmed for now. Your requests and past appointments are kept here.</p>
      <?php endif; ?>
      <?php if ($waiting): ?><p class="or-hand"><?= $waiting === 1 ? 'One request is waiting for an answer' : $waiting . ' requests are waiting for an answer' ?></p><?php endif; ?>
      <div class="or-acts"><a class="btn btn-primary" href="index.php?action=medical_network">Book a new appointment</a>
      <?php if ($next): ?><a class="or-link" href="index.php?action=appointment_ics&amp;id=<?= (int) $next['id'] ?>">Add to my calendar</a><?php endif; ?></div>
    </div>
  </section>

  <?php require __DIR__ . '/calendar_panel.php'; ?>

  <section class="mn-rdv-list" aria-labelledby="mn-rdv-title">
    <div class="mn-rdv-head">
      <h2 id="mn-rdv-title">All my appointments</h2>
      <div class="mn-tabs" role="group" aria-label="Filter appointments">
        <button type="button" data-ux-filter="all" aria-pressed="true">All</button>
        <button type="button" data-ux-filter="confirme" aria-pressed="false">Confirmed</button>
        <button type="button" data-ux-filter="en_attente" aria-pressed="false">Waiting</button>
        <button type="button" data-ux-filter="history" aria-pressed="false">History</button>
      </div>
    </div>
    <p id="ux-empty" class="mn-empty" hidden>No appointments in this category.</p>

    <?php if (empty($appointments)): ?>
      <div class="mn-empty">
        <h3>No appointments yet</h3>
        <p>When you book a consultation, it shows up here.</p>
        <a class="btn btn-primary" href="index.php?action=medical_network">Find a professional</a>
      </div>
    <?php else: ?>
      <div class="mn-rdv-items">
      <?php foreach ($appointments as $rdv):
          $dateRdv = new DateTime($rdv['date_rdv'] . ' ' . $rdv['heure']);
          $isFuture = $dateRdv > $now;
          $canEdit = $rdv['statut'] === 'en_attente' && $dateRdv >= new DateTime('+24 hours');
          $online = $rdv['mode'] === 'en_ligne';
      ?>
        <article class="mn-rdv-card is-<?= e($rdv['statut']) ?>" data-ux-status="<?= e($rdv['statut']) ?>">
          <div class="mn-date" aria-hidden="true">
            <span><?= e($dateRdv->format('M')) ?></span>
            <strong><?= e($dateRdv->format('d')) ?></strong>
            <small><?= e($dateRdv->format('H:i')) ?></small>
          </div>
          <div class="mn-rdv-body">
            <div class="mn-rdv-top">
              <h3><?= e($rdv['professional_name']) ?></h3>
              <span class="mn-status"><?= e($statuts[$rdv['statut']] ?? $rdv['statut']) ?></span>
            </div>
            <p class="sr-only"><?= e($dateRdv->format('l j F Y, H:i')) ?></p>
            <ul class="mn-info">
              <li><?= e(speciality_label($rdv['specialite'] ?? '')) ?></li>
              <?php if (!empty($rdv['ville'])): ?><li><?= e($rdv['ville']) ?></li><?php endif; ?>
              <li><?= $online ? 'Online' : 'In person' ?></li>
              <li><?= e($dateRdv->format('l j F Y')) ?></li>
            </ul>
            <?php if (trim((string) ($rdv['motif'] ?? '')) !== ''): ?><p class="mn-desc"><?= nl2br(e($rdv['motif'])) ?></p><?php endif; ?>

            <div class="mn-rdv-actions">
              <?php if ($online && $rdv['statut'] === 'confirme'): ?>
                <a class="btn btn-primary" href="index.php?action=medical_video&amp;id=<?= (int) $rdv['id'] ?>" target="_blank" rel="noopener noreferrer">Join the video call (test)</a>
              <?php endif; ?>

              <?php if ($isFuture && $rdv['statut'] === 'confirme'): ?><a class="mn-btn-soft" href="index.php?action=appointment_ics&amp;id=<?= (int) $rdv['id'] ?>">Add to my calendar</a><?php endif; ?>
              <?php if ($isFuture && in_array($rdv['statut'], ['en_attente', 'confirme'], true)): ?>
                <form method="POST" class="medical-confirm-form" data-confirm="Do you want to cancel this appointment?" action="index.php?action=appointment_cancel">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                  <button type="submit" class="mn-btn-soft">Cancel the appointment</button>
                </form>
              <?php endif; ?>

              <?php if (in_array($rdv['statut'], ['annule', 'refuse'], true)): ?>
                <form method="POST" class="medical-confirm-form" data-confirm="Do you want to permanently delete this appointment?" action="index.php?action=appointment_delete">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                  <button type="submit" class="mn-btn-soft is-danger">Delete</button>
                </form>
              <?php endif; ?>
            </div>

            <?php if ($canEdit): ?>
              <details class="mn-edit">
                <summary>Change this request</summary>
                <form method="POST" class="appointment-edit-form" action="index.php?action=appointment_update" novalidate>
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                  <div class="mn-edit-grid">
                    <div class="mn-field"><label for="ed-date-<?= (int) $rdv['id'] ?>">Day</label><input id="ed-date-<?= (int) $rdv['id'] ?>" type="date" name="date_rdv" value="<?= e($rdv['date_rdv']) ?>"></div>
                    <div class="mn-field"><label for="ed-time-<?= (int) $rdv['id'] ?>">Time</label><input id="ed-time-<?= (int) $rdv['id'] ?>" type="time" name="heure" step="1800" value="<?= e(substr($rdv['heure'], 0, 5)) ?>"></div>
                    <div class="mn-field"><label for="ed-mode-<?= (int) $rdv['id'] ?>">Consultation type</label><select id="ed-mode-<?= (int) $rdv['id'] ?>" name="mode"><option value="presentiel" <?= !$online ? 'selected' : '' ?>>In person</option><option value="en_ligne" <?= $online ? 'selected' : '' ?>>Online</option></select></div>
                  </div>
                  <div class="mn-field"><label for="ed-motif-<?= (int) $rdv['id'] ?>">Reason</label><textarea id="ed-motif-<?= (int) $rdv['id'] ?>" name="motif" rows="3"><?= e($rdv['motif'] ?? '') ?></textarea></div>
                  <p class="mn-error form-error"></p>
                  <button type="submit" class="btn btn-primary">Save changes</button>
                </form>
              </details>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</main>

<?php require_once FRONT_INC . 'public_footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
<script src="js/home-template.js?v=58"></script>
<script src="js/medical-network.js"></script>
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script><script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script><script src="js/medical-tools.js"></script></body>
</html>
