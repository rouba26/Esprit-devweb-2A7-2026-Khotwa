<?php
$pageTitle = $professional['username'];
$currentPage = 'medical_network';
$homeLook = true;
$place = 'medical';
$description = trim((string) ($professional['description'] ?? ''));
$pro = $professional;
$pid = (int) $professional['id'];
$isMember = ($_SESSION['role'] ?? '') === 'user';
$free = array_slice(array_filter((new SmartHealthModel())->days($pid), static fn($d) => $d['free'] > 0), 0, 4, true);
$hours = substr((string) $professional['horaire_debut'], 0, 5) . ' to ' . substr((string) $professional['horaire_fin'], 0, 5);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php require_once FRONT_INC . 'head.php'; ?>
</head>
<body id="top" class="acct pl pl-hall">
<?php require_once FRONT_INC . 'public_nav.php'; ?>

<main class="mn mn-pro kh-medical" id="main">
  <?php render_flashes(); ?>
  <a class="or-link" href="index.php?action=medical_network">All professionals</a>

  <section class="md-visit">
    <div class="md-front" data-see><?php include __DIR__ . '/_door.php'; ?></div>
    <div class="md-card">
      <div class="md-plate is-big"><img src="<?= e(avatar_url($professional['photo'])) ?>" alt=""><span><strong role="heading" aria-level="1"><?= e($professional['username']) ?></strong><small><?= e(speciality_label($professional['specialite'] ?? '')) ?></small></span></div>
      <p class="md-about"><?= $description !== '' ? nl2br(e($description)) : 'This professional has not written a presentation yet.' ?></p>
      <dl class="md-facts">
        <div><dt>Where</dt><dd><?= e(($professional['ville'] ?? '') !== '' ? mb_convert_case($professional['ville'], MB_CASE_TITLE) : 'Not given') ?></dd></div>
        <div><dt>Opening hours</dt><dd><?= e($hours) ?></dd></div>
        <div><dt>How</dt><dd>At the practice, or by video call from wherever you feel comfortable</dd></div>
        <div><dt>Checked</dt><dd>Profile verified by the KHOTWA team</dd></div>
      </dl>
    </div>
  </section>

  <section class="md-times" aria-labelledby="md-times-title">
    <h2 id="md-times-title">The next free days</h2>
    <?php if (!$free): ?><p>No free time in the next three weeks. New times open every day.</p><?php else: ?>
    <ul>
      <?php foreach ($free as $day => $d): $label = date('l', strtotime($day)); ?>
        <li><?php $inside = '<span>' . e(date('M', strtotime($day))) . '</span><strong>' . e(date('j', strtotime($day))) . '</strong><small>' . e($label) . '<br>from ' . e($d['first']) . '</small>'; ?>
          <?php if ($isMember): ?><a class="md-tear" href="index.php?action=appointment_booking&amp;id=<?= $pid ?>&amp;day=<?= e($day) ?>" aria-label="Book on <?= e(date('l j F', strtotime($day))) ?>"><?= $inside ?></a><?php else: ?><span class="md-tear"><?= $inside ?></span><?php endif; ?></li>
      <?php endforeach; ?>
    </ul><?php endif; ?>
    <?php if ($isMember): ?><a class="btn btn-primary" href="index.php?action=appointment_booking&amp;id=<?= $pid ?>">Book an appointment</a>
    <?php elseif (empty($_SESSION['user_id'])): ?><a class="btn btn-primary" href="index.php?action=login">Log in to book</a><?php endif; ?>
  </section>
</main>

<?php require_once FRONT_INC . 'public_footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
<script src="js/home-template.js?v=58"></script><script src="<?= so_asset('js/khotwa-orientation.js') ?>"></script>
</body>
</html>
