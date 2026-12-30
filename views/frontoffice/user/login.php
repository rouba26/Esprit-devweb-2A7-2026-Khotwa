<?php
$homeLook = true;
$place = 'home';
$pageTitle = 'Log in';
$currentPage = 'login';

// list of errors (empty the first time)
if (!isset($errors)) {
    $errors = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="acct pl pl-home">
<?php include_once FRONT_INC . 'public_nav.php'; ?>
<main class="hm-in" id="main">
  <div class="or-way" data-d="recovery" data-see aria-hidden="true"><img src="assets/world/door-recovery.webp" width="1000" height="1029" alt=""><span><i></i><i></i></span></div>
  <div class="panel">
    <h1>Welcome back</h1>
    <p>Your things are where you left them.</p>
    <?php render_flashes(); render_errors($errors); ?>
    <form method="post" action="index.php?action=login" data-validate novalidate>
      <?= csrf_field() ?>
      <label for="email">Email address</label>
      <input type="email" id="email" name="email" value="<?= old('email') ?>" autocomplete="email">
      <label for="password">Password</label>
      <div class="pw"><input type="password" id="password" name="password" autocomplete="current-password"><button type="button" class="pw-toggle" data-pw-toggle>Show</button></div>
      <button class="btn btn-primary btn-block" type="submit">Log in</button>
    </form>
    <p class="links"><a href="index.php?action=forgot">Forgot your password?</a><span>No account yet? <a href="index.php?action=register">Sign up</a></span></p>
  </div>
</main>
<?php include_once FRONT_INC . 'public_footer.php'; include_once FRONT_INC . 'scripts.php'; ?>
<script src="js/home-template.js?v=58"></script>
<script src="<?= so_asset('js/khotwa-orientation.js') ?>"></script>
</body>
</html>
