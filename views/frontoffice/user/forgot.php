<?php
$homeLook = true;
$place = 'home';
$pageTitle = 'Forgot password';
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
    <h1>Forgot your password?</h1>
    <?php render_errors($errors); ?>
    <?php if (!empty($sent)): ?>
      <div class="alert alert-success">If this address matches an account, a reset link has just been sent (valid for 1 hour).</div>
      <?php if (!empty($devLink)): ?>
        <div class="alert alert-warning"><b>Development mode:</b> no real email is sent locally. Use this link (also copied to <code>storage/mails.log</code>):<br><a href="<?= e($devLink) ?>"><?= e($devLink) ?></a></div>
      <?php endif; ?>
    <?php else: ?>
      <p>Enter your email address and we will send you a link to choose a new password.</p>
      <form method="post" action="index.php?action=forgot" data-validate novalidate>
        <?= csrf_field() ?>
        <label for="email">Email address</label>
        <input type="email" id="email" name="email" value="<?= old('email') ?>">
        <button class="btn btn-primary btn-block" type="submit">Send the link</button>
      </form>
    <?php endif; ?>
    <p class="links"><a href="index.php?action=login">Back to log in</a></p>
  </div>
</main>
<?php include_once FRONT_INC . 'public_footer.php'; include_once FRONT_INC . 'scripts.php'; ?>
<script src="js/home-template.js?v=58"></script>
<script src="<?= so_asset('js/khotwa-orientation.js') ?>"></script>
</body>
</html>
