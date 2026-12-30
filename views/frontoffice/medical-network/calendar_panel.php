<section class="card kh-planning mn-cal" id="planning">
  <div class="kh-section-heading"><div><h2>My calendar</h2><p>Select a day or an appointment to see its details.</p></div></div>
  <div class="kh-calendar-layout">
    <div id="medical-calendar" data-off="<?= e(json_encode(array_column($off ?? [], 'day_off'))) ?>" data-events="<?= e(json_encode(array_map(fn($a) => array_intersect_key($a, array_flip(['id','date_rdv','heure','mode','statut'])), $appointments))) ?>"></div>
    <aside class="kh-day-panel">
      <h3 id="kh-day-title">Upcoming appointments</h3>
      <div id="kh-day-events"></div>
      <div class="kh-legend"><span class="is-ok">Confirmed</span><span class="is-wait">Pending</span><?php if (isset($off)): ?><span class="is-off">Day off</span><?php endif; ?></div>
    </aside>
  </div>
</section>
