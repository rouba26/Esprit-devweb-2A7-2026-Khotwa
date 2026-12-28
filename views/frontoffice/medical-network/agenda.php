<?php
$pageTitle = 'My agenda';
$proTab = 'agenda';
$proCalendar = true;
$proAgendaFilter = true;

$now = new DateTime();
$grouped = [];
$upcoming = 0; $online = 0; $todayCount = 0;
foreach ($appointments as $rdv) {
    $grouped[$rdv['date_rdv']][] = $rdv;
    if (new DateTime($rdv['date_rdv'] . ' ' . $rdv['heure']) >= $now) { $upcoming++; }
    if ($rdv['mode'] === 'en_ligne') { $online++; }
    if ($rdv['date_rdv'] === date('Y-m-d')) { $todayCount++; }
}
$dayLabel = static function (string $d): string {
    if ($d === date('Y-m-d')) { return 'Today'; }
    if ($d === date('Y-m-d', strtotime('+1 day'))) { return 'Tomorrow'; }
    return date('l j F', strtotime($d));
};
require __DIR__ . '/_pro_top.php';
?>
  <section class="mn-rdv-hero">
    <div class="md-cal" aria-hidden="true"><span><?= e(date('F')) ?></span><strong><?= e(date('j')) ?></strong><small><?= e(date('l')) ?></small></div>
    <div>
      <h1>My agenda</h1>
      <p class="mn-lead">Your confirmed consultations, day by day. Block a day off when you need one.</p>
      <a class="btn btn-primary" href="index.php?action=professional_appointments">See the requests</a>
    </div>
    <ul class="mn-rdv-stats">
      <li style="--c:#DCEFE4"><strong><?= $todayCount ?></strong><span>today</span></li>
      <li style="--c:#FFF0D6"><strong><?= $upcoming ?></strong><span>coming up</span></li>
      <li style="--c:#E6E0F7"><strong><?= $online ?></strong><span>online</span></li>
    </ul>
  </section>

  <?php require __DIR__ . '/calendar_panel.php'; ?>

  <div class="pp-two">
    <section class="pp-card" aria-labelledby="pp-days-title">
      <div class="pp-head">
        <h2 id="pp-days-title">Day by day</h2>
        <div class="pp-filter">
          <label for="agenda-date" class="sr-only">Show one day</label>
          <input type="date" id="agenda-date">
          <button type="button" id="agenda-reset" class="mn-btn-soft">All days</button>
        </div>
      </div>
      <?php if (!$grouped): ?>
        <div class="pp-empty">
          <strong>Your agenda is free</strong>
          <p>When you accept a request, the consultation appears here.</p>
          <a class="pf-link" href="index.php?action=professional_appointments">See the requests</a>
        </div>
      <?php else: ?>
        <?php foreach ($grouped as $date => $list): ?>
          <div class="pp-day<?= $date < date('Y-m-d') ? ' pp-past' : '' ?>" data-agenda-day="<?= e($date) ?>">
            <h3><?= e($dayLabel($date)) ?> <small><?= e(date('d/m/Y', strtotime($date))) ?></small></h3>
            <ol class="pp-slots">
              <?php foreach ($list as $rdv):
                $start = new DateTime($rdv['date_rdv'] . ' ' . $rdv['heure']);
                $end = (clone $start)->modify('+30 minutes');
                $isOnline = $rdv['mode'] === 'en_ligne';
              ?>
                <li>
                  <span class="pp-time"><?= e($start->format('H:i')) ?><small><?= e($end->format('H:i')) ?></small></span>
                  <span class="pp-who"><strong><?= e($rdv['patient_name']) ?></strong><small><?= $isOnline ? 'Online consultation' : 'In-person consultation' ?></small></span>
                  <?php if ($isOnline): ?><a class="mn-btn-soft" href="index.php?action=medical_video&amp;id=<?= (int) $rdv['id'] ?>" target="_blank" rel="noopener noreferrer">Join the call (test)</a><?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ol>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>

    <?php if (isset($off)): ?>
    <section class="pp-card pp-off" aria-labelledby="pp-off-title">
      <h2 id="pp-off-title">Days off</h2>
      <p class="pp-note">Patients can't book on a blocked day. A day with appointments can't be blocked.</p>
      <form method="post" action="index.php?action=smart_off" class="pp-off-form smart-validate">
        <?= csrf_field() ?>
        <label for="pp-off-date" class="sr-only">Day to block</label>
        <input id="pp-off-date" type="date" name="date" min="<?= date('Y-m-d') ?>" required>
        <button class="btn btn-primary">Block the day</button>
      </form>
      <?php if (!$off): ?>
        <p class="pp-note">No days blocked.</p>
      <?php else: ?>
        <ul class="pp-off-list">
          <?php foreach ($off as $d): ?>
            <li>
              <span><?= e(date('l j F Y', strtotime($d['day_off']))) ?></span>
              <form method="post" action="index.php?action=smart_on"><?= csrf_field() ?><input type="hidden" name="date" value="<?= e($d['day_off']) ?>"><button class="mn-btn-soft">Reopen</button></form>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <a class="pf-link" href="index.php?action=profile_edit">Change my working hours</a>
    </section>
    <?php endif; ?>
  </div>
<?php require __DIR__ . '/_pro_bottom.php'; ?>
