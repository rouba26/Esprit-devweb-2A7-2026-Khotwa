<?php
$pageTitle = 'My consultations';
$proTab = 'consultations';
$thisMonth = count(array_filter($consultations, static fn($c) => substr((string) $c['date_consultation'], 0, 7) === date('Y-m')));
$patients = count(array_unique(array_column($consultations, 'patient_name')));
require __DIR__ . '/_pro_top.php';
?>
  <section class="mn-rdv-hero">
    <div class="md-cal" aria-hidden="true"><span><?= e(date('F')) ?></span><strong><?= e(date('j')) ?></strong><small><?= e(date('l')) ?></small></div>
    <div>
      <h1>My consultations</h1>
      <p class="mn-lead">The reports you write after each completed appointment. Only you and the KHOTWA team can read them.</p>
      <a class="btn btn-primary" href="index.php?action=consultation_new">Write a new report</a>
    </div>
    <ul class="mn-rdv-stats">
      <li style="--c:#E6E0F7"><strong><?= count($consultations) ?></strong><span>reports</span></li>
      <li style="--c:#DCEFE4"><strong><?= $thisMonth ?></strong><span>this month</span></li>
      <li style="--c:#FFF0D6"><strong><?= $patients ?></strong><span>patients</span></li>
    </ul>
  </section>

  <section class="mn-rdv-list" aria-labelledby="pp-cons-title">
    <div class="mn-rdv-head">
      <h2 id="pp-cons-title">My reports</h2>
      <?php if ($consultations): ?>
        <label class="pp-search"><span class="sr-only">Search by patient or reason</span><input type="search" data-pp-search placeholder="Search by patient or reason"></label>
      <?php endif; ?>
    </div>
    <p class="mn-empty" data-pp-none hidden>No report matches your search.</p>

    <?php if (!$consultations): ?>
      <div class="mn-empty">
        <h3>No reports yet</h3>
        <p>Once you mark an appointment as completed, you can write its report here.</p>
        <a class="btn btn-primary" href="index.php?action=consultation_new">Write a report</a>
      </div>
    <?php else: ?>
      <div class="pp-reports">
        <?php foreach ($consultations as $c):
          $t = strtotime((string) $c['date_consultation']);
        ?>
          <article class="pp-report" data-pp-text="<?= e(mb_strtolower($c['patient_name'] . ' ' . $c['motif'])) ?>">
            <div class="pp-report-top">
              <div>
                <h3><?= e($c['patient_name']) ?></h3>
                <small><?= e($t ? date('j F Y, H:i', $t) : $c['date_consultation']) ?></small>
              </div>
              <span class="mn-status">Report</span>
            </div>
            <p class="pp-reason"><?= e($c['motif']) ?></p>
            <p class="pp-meta">Appointment of <?= e(date('j F Y', strtotime($c['date_rdv']))) ?> at <?= e(substr($c['heure'], 0, 5)) ?></p>
            <div class="mn-rdv-actions">
              <a class="btn btn-primary" href="index.php?action=consultation_edit&amp;id=<?= (int) $c['id'] ?>">Open and edit</a>
              <form method="post" action="index.php?action=consultation_delete" data-confirm="Delete this report? This can't be undone.">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <button class="mn-btn-soft is-danger" type="submit">Delete</button>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
<?php $proSearch = true; require __DIR__ . '/_pro_bottom.php'; ?>
