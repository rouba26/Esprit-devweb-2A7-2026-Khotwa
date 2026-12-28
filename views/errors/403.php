<?php $pageTitle = 'Access denied'; $currentPage = ''; $homeLook = true; $place = 'home'; ?>
<!DOCTYPE html>
<html lang="en">
<head><?php include_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="acct pl pl-home">
<?php include_once FRONT_INC . 'public_nav.php'; ?>
<main id="main" class="or-out">
  <section class="or-street"><div class="container or-street-in">
    <div class="or-say"><h1>This door needs another key.</h1><p>Your account does not give access to this page. If you have another account, log in with it.</p>
      <div class="or-acts"><a class="btn btn-primary" href="index.php?action=home">Back to the home page</a><a class="or-link" href="index.php?action=dashboard">Go to my space</a></div></div>
    <div class="or-way" data-d="medical" aria-hidden="true"><img src="assets/world/door-medical.webp" width="1000" height="1029" alt=""><span><i></i><i></i></span></div>
  </div></section>
</main>
<?php include_once FRONT_INC . 'public_footer.php'; include_once FRONT_INC . 'scripts.php'; ?>
<script src="js/home-template.js?v=58"></script>
<script src="<?= so_asset('js/khotwa-orientation.js') ?>"></script>
</body>
</html>
