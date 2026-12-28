<?php
$pageTitle = 'Medical Network';
$currentPage = 'medical_network';
$homeLook = true;
$place = 'medical';
$isMember = ($_SESSION['role'] ?? '') === 'user';
$spec = trim(is_string($_GET['spec'] ?? null) ? $_GET['spec'] : '');
$city = trim(is_string($_GET['city'] ?? null) ? $_GET['city'] : '');
$specs = array_values(array_unique(array_filter(array_column($professionals, 'specialite'))));
$cities = [];
foreach ($professionals as $p) { if (trim((string) $p['ville']) !== '') { $cities[mb_strtolower(trim($p['ville']))] = mb_convert_case(trim($p['ville']), MB_CASE_TITLE); } }
$professionals = (new SmartHealthModel())->directory($professionals, $spec, $city);
$asked = ($spec !== '' ? 2 : 0) + ($city !== '' ? 1 : 0);
$dayName = static fn(string $d): string => $d === date('Y-m-d') ? 'Today' : ($d === date('Y-m-d', strtotime('+1 day')) ? 'Tomorrow' : date('l j F', strtotime($d)));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php require_once FRONT_INC . 'head.php'; ?><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css"><link rel="stylesheet" href="css/medical-tools.css">
</head>
<body id="top" class="acct pl pl-hall">
<?php require_once FRONT_INC . 'public_nav.php'; ?>

<main class="mn kh-medical" id="main">
  <?php render_flashes(); ?>

  <header class="md-hello">
    <div>
      <h1>Which door would you like to knock on?</h1>
      <p>Every professional here has been checked by the KHOTWA team. Take your time: you can read a profile without booking anything.</p>
    </div>
    <form method="get" class="md-ask">
      <input type="hidden" name="action" value="medical_network">
      <p>I'm looking for <label><span class="sr-only">Specialty</span><select name="spec"><option value="">any professional</option><?php foreach ($specs as $v): ?><option value="<?= e($v) ?>"<?= $v === $spec ? ' selected' : '' ?>><?= e(mb_strtolower(speciality_label($v))) ?></option><?php endforeach; ?></select></label>
      <label>in <select name="city"><option value="">any city</option><?php foreach ($cities as $k => $v): ?><option value="<?= e($k) ?>"<?= $k === mb_strtolower($city) ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></label></p>
      <button class="btn btn-primary" type="submit">Show me</button><?php if ($asked): ?><a class="or-link" href="index.php?action=medical_network">Start over</a><?php endif; ?>
    </form>
  </header>

  <section class="mn-list" aria-labelledby="mn-list-title">
    <div class="md-bar">
      <h2 id="mn-list-title">The consulting rooms</h2>
      <label class="pl-search"><span class="sr-only">Search a professional</span><input id="kh-directory-search" type="search" placeholder="Name, specialty or city"></label>
      <p id="kh-filter-count" aria-live="polite"><?= count($professionals) ?> professional(s) available</p>
    </div>
    <?php if (empty($professionals)): ?>
      <div class="mn-empty"><h3>No professionals available yet</h3><p>New professionals join regularly. Come back soon.</p></div>
    <?php else: ?>
      <div class="md-hall">
        <?php foreach ($professionals as $pro): $id = (int) $pro['id']; ?>
          <article class="md-room kh-pro-card">
            <a class="md-doorway" href="index.php?action=professional_details&amp;id=<?= $id ?>" tabindex="-1" aria-hidden="true"><?php include __DIR__ . '/_door.php'; ?></a>
            <div class="md-side">
              <a class="md-plate" href="index.php?action=professional_details&amp;id=<?= $id ?>">
                <img src="<?= e(avatar_url($pro['photo'])) ?>" alt="">
                <span><strong><?= e($pro['username']) ?></strong><small><?= e(speciality_label($pro['specialite'] ?? '')) ?></small></span>
              </a>
              <?php if ($asked && $pro['match'] === $asked): ?><p class="or-hand">Matches what you asked for</p><?php endif; ?>
              <p class="md-where"><?= e(implode(', ', array_filter([$cities[mb_strtolower(trim((string) $pro['ville']))] ?? '', 'open ' . substr((string) $pro['horaire_debut'], 0, 5) . ' to ' . substr((string) $pro['horaire_fin'], 0, 5)]))) ?></p>
              <p class="md-next"><?php if ($pro['next']): ?>Next free time <strong><?= e($dayName($pro['next'][0])) ?>, <?= e($pro['next'][1]) ?></strong><?php else: ?>No free time in the next three weeks<?php endif; ?></p>
              <div class="or-acts">
                <?php if ($isMember): ?>
                  <a class="btn btn-primary" href="index.php?action=appointment_booking&amp;id=<?= $id ?>">Book an appointment</a>
                <?php elseif (empty($_SESSION['user_id'])): ?>
                  <a class="btn btn-primary" href="index.php?action=login">Log in to book</a>
                <?php endif; ?>
                <a class="or-link" href="index.php?action=professional_details&amp;id=<?= $id ?>">View profile</a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <p class="pl-small">The order follows your choices, then the first free time. It is not a medical recommendation.</p>
    <?php endif; ?>
  </section>

  <?php require __DIR__ . '/map_panel.php'; ?>
</main>

<?php require_once FRONT_INC . 'public_footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
<script src="js/home-template.js?v=58"></script>
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script><script src="js/medical-tools.js"></script></body>
</html>
