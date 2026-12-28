<?php
$homeLook = true;
$place = 'home';
$pageTitle = 'New password';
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
  <div class="or-way" data-d="recovery" aria-hidden="true"><img src="assets/world/door-recovery.webp" width="1000" height="1029" alt=""><span><i></i><i></i></span></div>
  <div class="panel">
    <h1>New password</h1>
    <?php if (empty($valid)): ?>
      <div class="alert alert-error">This link is invalid or has expired. Please request a new one.</div>
      <p class="links"><a href="index.php?action=forgot">Request a new link</a></p>
    <?php else: ?>
      <?php render_errors($errors); ?>
      <form method="post" action="index.php?action=reset&amp;token=<?= e($token) ?>" data-validate novalidate>
        <?= csrf_field() ?>
        <label for="password">New password</label>
        <div class="pw"><input type="password" id="password" name="password" autocomplete="new-password" data-strength><button type="button" class="pw-toggle" data-pw-toggle>Show</button></div>
        <div class="strength" id="strength"><i></i></div>
        <label for="password_confirm">Confirm</label>
        <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password">
        <button class="btn btn-primary btn-block" type="submit">Save</button>
      </form>
    <?php endif; ?>
  </div>
</main>
<?php include_once FRONT_INC . 'public_footer.php'; include_once FRONT_INC . 'scripts.php'; ?>
<script src="js/home-template.js?v=58"></script>
<script src="<?= so_asset('js/khotwa-orientation.js') ?>"></script>
</body>
</html>
