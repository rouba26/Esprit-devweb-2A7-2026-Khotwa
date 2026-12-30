<?php
$pageTitle = 'Practice location';
$proTab = 'location';
$proMap = true;
$proCalendar = false;
$isPro = $role === 'professional';
$mine = null;
if ($isPro) {
    foreach ($locations as $l) {
        if ((int) $l['id'] === (int) $_SESSION['user_id']) { $mine = $l; break; }
    }
}
$soon = array_values(array_filter($appointments ?? [], static function ($a) {
    $t = strtotime($a['date_rdv'] . ' ' . $a['heure']);
    return $t >= time() && $t - time() <= 86400;
}));
require __DIR__ . '/_pro_top.php';
?>
  <section class="mn-rdv-hero">
    <div class="md-cal" aria-hidden="true"><span><?= e(date('F')) ?></span><strong><?= e(date('j')) ?></strong><small><?= e(date('l')) ?></small></div>
    <div>
      <h1>Practice location</h1>
      <p class="mn-lead">Place your practice on the map so patients nearby can find you and book.</p>
      <?php if ($isPro): ?>
        <p class="pp-pin-state <?= $mine ? 'is-set' : '' ?>"><?= $mine ? 'Your practice is on the map.' : "Your practice isn't on the map yet." ?></p>
      <?php endif; ?>
    </div>
    <ul class="mn-rdv-stats">
      <li style="--c:#D3E9F2"><strong><?= count($locations) ?></strong><span>practices on the map</span></li>
      <?php if ($isPro): ?><li style="--c:#FFF0D6"><strong><?= count($soon) ?></strong><span>in the next 24 h</span></li><?php endif; ?>
    </ul>
  </section>

  <div class="pp-map-layout">
    <section class="pp-card kh-map-zone" id="explorer" aria-labelledby="pp-map-title">
      <h2 id="pp-map-title">The map</h2>
      <p class="pp-note">Only public practice addresses are shown, never a home address.</p>
      <div id="medical-map" data-locations="<?= e(json_encode($locations, JSON_UNESCAPED_UNICODE)) ?>"></div>
      <p id="map-status" class="pp-note"></p>
    </section>

    <?php if ($isPro): ?>
    <section class="pp-card" aria-labelledby="pp-place-title">
      <h2 id="pp-place-title">Place my practice</h2>
      <ol class="pp-steps">
        <li>Search for the address, or use your current location</li>
        <li>Check the pin, or click the map to move it</li>
        <li>Save</li>
      </ol>
      <form action="index.php?action=medical_location" method="post" id="location-form" novalidate>
        <?= csrf_field() ?>
        <input name="latitude" type="hidden"><input name="longitude" type="hidden">
        <div class="mn-field">
          <label for="kh-address">Public address of the practice</label>
          <input id="kh-address" type="search" placeholder="Avenue Habib Bourguiba, Tunis">
        </div>
        <div class="pp-row">
          <button type="button" id="kh-search" class="mn-btn-soft">Search</button>
          <button type="button" id="kh-gps" class="mn-btn-soft">Use my location</button>
        </div>
        <div id="kh-results" class="pp-results"></div>
        <p id="kh-selection" class="pp-note" aria-live="polite">Click on the map to place your practice.</p>
        <button class="btn btn-primary">Save the location</button>
        <p id="location-error" class="mn-error"></p>
      </form>
    </section>
    <?php endif; ?>
  </div>
<?php require __DIR__ . '/_pro_bottom.php'; ?>
