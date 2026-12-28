<?php
// Sign-in window of the public pages: every button opens it for a visitor who is not logged in
?>
<?php if (empty($_SESSION['user_id'])): ?>
<div class="modal signin" id="signin"<?= isset($_GET['signin']) ? ' data-autoopen' : '' ?> role="dialog" aria-modal="true" aria-labelledby="signin-t"><div class="modal-box signin-box"><button class="modal-x" type="button" aria-label="Close">✕</button>
 <h2 id="signin-t">Take your first step</h2>
 <p class="signin-lead"><?= isset($_GET['signin']) ? 'Log in to open this page. It only takes a moment.' : 'Log in to continue at your own pace.' ?></p>
 <form method="post" action="index.php?action=login" class="signin-form" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="next" value="">
  <div class="field"><label for="si-email">Email address</label><input class="input" type="email" id="si-email" name="email" autocomplete="email" required></div>
  <div class="field"><label for="si-password">Password</label><div class="pw-wrap"><input class="input" type="password" id="si-password" name="password" autocomplete="current-password" required><button type="button" class="pw-show" data-pw-show aria-controls="si-password">Show</button></div></div>
  <p class="signin-error" role="alert" hidden></p>
  <button class="btn btn-primary signin-submit" type="submit">Log in <span class="steps" aria-hidden="true"><i></i><i></i><i></i></span></button>
 </form>
 <div class="signin-links"><a class="link" href="index.php?action=forgot">Forgot your password?</a><span>No account yet? <a class="link" href="index.php?action=register">Sign up</a></span></div>
</div></div>
<?php endif; ?>
