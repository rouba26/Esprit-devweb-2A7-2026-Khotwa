<?php $pageTitle = 'Notifications'; $currentPage = 'notifications'; $homeLook = true; $place = 'medical'; ?>
<!DOCTYPE html>
<html lang="en">
<head><?php require FRONT_INC . 'head.php'; ?></head>
<body id="top" class="acct pl pl-reception">
<?php require FRONT_INC . 'public_nav.php'; ?>
<main class="mn kh-medical" id="main">
  <?php render_flashes(); ?>
  <section class="mn-rdv-hero">
    <img class="md-bell" src="assets/places/bell.webp" width="320" height="192" alt="">
    <div><h1>My notifications</h1><p class="mn-lead"><?= $notices ? 'The latest news about your appointments.' : 'You are all caught up.' ?></p></div>
  </section>
  <?php if ($notices): ?>
  <section class="md-news">
    <ul><?php foreach ($notices as $n): ?><li><?= e($n) ?></li><?php endforeach; ?></ul>
    <form method="post" action="index.php?action=smart_read"><?= csrf_field() ?><button class="btn btn-primary">Mark as read</button></form>
  </section>
  <?php endif; ?>
</main>
<?php require FRONT_INC . 'public_footer.php'; require FRONT_INC . 'scripts.php'; ?>
<script src="js/home-template.js?v=58"></script>
</body>
</html>
