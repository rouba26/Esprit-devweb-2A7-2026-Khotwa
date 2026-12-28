<?php
$pageTitle = 'Appointment requests';
$proTab = 'requests';

$statuts = [
    'en_attente' => 'Waiting for you',
    'confirme' => 'Confirmed',
    'refuse' => 'Declined',
    'annule' => 'Cancelled by the patient',
    'termine' => 'Completed',
];
$now = new DateTime();
$waiting = 0; $toClose = 0; $coming = 0;
foreach ($appointments as $a) {
    $start = new DateTime($a['date_rdv'] . ' ' . $a['heure']);
    $end = (clone $start)->modify('+30 minutes');
    if ($a['statut'] === 'en_attente') { $waiting++; }
    if ($a['statut'] === 'confirme' && $end <= $now) { $toClose++; }
    if ($a['statut'] === 'confirme' && $start > $now) { $coming++; }
}
// waiting first, then confirmed (soonest first), then the history (most recent first)
$rank = static fn(array $r): int => ['en_attente' => 0, 'confirme' => 1][$r['statut']] ?? 2;
usort($appointments, static function ($x, $y) use ($rank) {
    $kx = $x['date_rdv'] . ' ' . $x['heure']; $ky = $y['date_rdv'] . ' ' . $y['heure'];
    return [$rank($x), $rank($x) === 2 ? $ky : $kx] <=> [$rank($y), $rank($y) === 2 ? $kx : $ky];
});
require __DIR__ . '/_pro_top.php';
?>
  <section class="mn-rdv-hero">
    <div class="md-cal" aria-hidden="true"><span><?= e(date('F')) ?></span><strong><?= e(date('j')) ?></strong><small><?= e(date('l')) ?></small></div>
    <div>
      <h1>Appointment requests</h1>
      <p class="mn-lead">Accept or decline what patients ask for, and close each consultation once it's done.</p>
      <a class="btn btn-primary" href="index.php?action=professional_agenda">Open my agenda</a>
    </div>
    <ul class="mn-rdv-stats">
      <li style="--c:#FFF0D6"><strong><?= $waiting ?></strong><span>waiting for you</span></li>
      <li style="--c:#DCEFE4"><strong><?= $coming ?></strong><span>confirmed, coming up</span></li>
      <li style="--c:#E6E0F7"><strong><?= $toClose ?></strong><span>to mark as completed</span></li>
    </ul>
  </section>

  <section class="mn-rdv-list" aria-labelledby="pp-req-title">
    <div class="mn-rdv-head">
      <h2 id="pp-req-title">All requests</h2>
      <div class="mn-tabs" role="group" aria-label="Filter requests">
        <button type="button" data-ux-filter="all" aria-pressed="true">All</button>
        <button type="button" data-ux-filter="en_attente" aria-pressed="false">Waiting</button>
        <button type="button" data-ux-filter="confirme" aria-pressed="false">Confirmed</button>
        <button type="button" data-ux-filter="history" aria-pressed="false">History</button>
      </div>
    </div>
    <p id="ux-empty" class="mn-empty" hidden>No requests in this category.</p>

    <?php if (empty($appointments)): ?>
      <div class="mn-empty">
        <h3>No requests yet</h3>
        <p>When a patient books with you, the request shows up here. Check that your practice is on the map so patients can find you.</p>
        <a class="btn btn-primary" href="index.php?action=medical_tools">Set my practice location</a>
      </div>
    <?php else: ?>
      <div class="mn-rdv-items">
      <?php foreach ($appointments as $rdv):
          $start = new DateTime($rdv['date_rdv'] . ' ' . $rdv['heure']);
          $end = (clone $start)->modify('+30 minutes');
          $online = $rdv['mode'] === 'en_ligne';
          $id = (int) $rdv['id'];
      ?>
        <article class="mn-rdv-card is-<?= e($rdv['statut']) ?>" data-ux-status="<?= e($rdv['statut']) ?>">
          <div class="mn-date" aria-hidden="true">
            <span><?= e($start->format('M')) ?></span>
            <strong><?= e($start->format('d')) ?></strong>
            <small><?= e($start->format('H:i')) ?></small>
          </div>
          <div class="mn-rdv-body">
            <div class="mn-rdv-top">
              <h3><?= e($rdv['patient_name']) ?></h3>
              <span class="mn-status"><?= e($statuts[$rdv['statut']] ?? $rdv['statut']) ?></span>
            </div>
            <ul class="mn-info">
              <li><?= e($start->format('l j F Y')) ?></li>
              <li><?= e($start->format('H:i')) ?> – <?= e($end->format('H:i')) ?></li>
              <li><?= $online ? 'Online' : 'In person' ?></li>
            </ul>
            <?php if (trim((string) ($rdv['motif'] ?? '')) !== ''): ?><p class="mn-desc"><?= nl2br(e($rdv['motif'])) ?></p><?php endif; ?>

            <div class="mn-rdv-actions">
              <?php if ($rdv['statut'] === 'en_attente'): ?>
                <?php if ($start > $now): ?>
                  <form method="POST" data-confirm="Accept this appointment?" action="index.php?action=appointment_status">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="statut" value="confirme">
                    <button type="submit" class="btn btn-primary">Accept</button>
                  </form>
                <?php else: ?>
                  <span class="pp-note">This time has passed, so it can only be declined.</span>
                <?php endif; ?>
                <form method="POST" data-confirm="Decline this appointment?" action="index.php?action=appointment_status">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="statut" value="refuse">
                  <button type="submit" class="mn-btn-soft is-danger">Decline</button>
                </form>
              <?php elseif ($rdv['statut'] === 'confirme'): ?>
                <?php if ($end <= $now): ?>
                  <form method="POST" data-confirm="Mark this consultation as completed?" action="index.php?action=appointment_status">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="statut" value="termine">
                    <button type="submit" class="btn btn-primary">Mark as completed</button>
                  </form>
                <?php elseif ($online): ?>
                  <a class="btn btn-primary" href="index.php?action=medical_video&amp;id=<?= $id ?>" target="_blank" rel="noopener noreferrer">Join the video call (test)</a>
                <?php endif; ?>
              <?php elseif ($rdv['statut'] === 'termine'): ?>
                <a class="mn-btn-soft" href="index.php?action=consultation_new">Write the report</a>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
<?php require __DIR__ . '/_pro_bottom.php'; ?>
