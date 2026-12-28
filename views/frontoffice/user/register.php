<?php
$homeLook = true;
$place = 'home';
$pageTitle = 'Sign up';
$currentPage = 'register';

// list of errors (empty the first time)
if (!isset($errors)) {
    $errors = [];
}

// type of account: "user" or "professional"
$type = 'user';
if (isset($_POST['type'])) {
    if ($_POST['type'] === 'professional') {
        $type = 'professional';
    }
} elseif (isset($_GET['type']) && $_GET['type'] === 'professional') {
    $type = 'professional';
}

// chosen speciality (after an error)
$specialite = get_value($_POST, 'specialite', '');
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="acct pl pl-home">
<?php include_once FRONT_INC . 'public_nav.php'; ?>
<main class="hm-in" id="main">
  <div class="or-way" data-d="orient" data-see aria-hidden="true"><img src="assets/world/door-orient.webp" width="1000" height="1029" alt=""><span><i></i><i></i></span></div>
  <div class="panel">
    <h1>Create my account</h1>
    <?php render_errors($errors); ?>
    <form method="post" action="index.php?action=register" data-validate novalidate>
      <?= csrf_field() ?>
      <div class="seg">
        <label><input type="radio" name="type" value="user" <?php if ($type === 'user') { echo 'checked'; } ?> data-type-switch> I am looking for help</label>
        <label><input type="radio" name="type" value="professional" <?php if ($type === 'professional') { echo 'checked'; } ?> data-type-switch> I am a professional</label>
      </div>

      <label for="username">Username <small>(no need for your real name)</small></label>
      <input type="text" id="username" name="username" value="<?= old('username') ?>" autocomplete="username" maxlength="50">
      <label for="email">Email address</label>
      <input type="email" id="email" name="email" value="<?= old('email') ?>" autocomplete="email" maxlength="150">
      <label for="password">Password <small>(at least 8 characters, one letter and one number)</small></label>
      <div class="pw"><input type="password" id="password" name="password" autocomplete="new-password" data-strength><button type="button" class="pw-toggle" data-pw-toggle>Show</button></div>
      <div class="strength" id="strength"><i></i></div>
      <label for="password_confirm">Confirm password</label>
      <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password">

      <fieldset class="pro-fields" data-pro-fields <?php if ($type !== 'professional') { echo 'hidden'; } ?>>
        <legend>Your professional profile</legend>
        <p class="hint">The team checks this information before approving your account.</p>
        <label for="specialite">Specialty</label>
        <select id="specialite" name="specialite">
          <option value="">Choose…</option>
          <?php foreach (UserController::SPECIALITES as $s): ?>
            <option value="<?= e($s) ?>" <?php if ($specialite === $s) { echo 'selected'; } ?>><?= e(speciality_label($s)) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="row2">
          <div><label for="ville">City</label><input type="text" id="ville" name="ville" value="<?= old('ville') ?>" maxlength="100"></div>
          <div><label for="telephone">Phone</label><input type="tel" id="telephone" name="telephone" value="<?= old('telephone') ?>" maxlength="20"></div>
        </div>
        <label for="numero_ordre">Registration / diploma number</label>
        <input type="text" id="numero_ordre" name="numero_ordre" value="<?= old('numero_ordre') ?>" maxlength="50">
        <label for="description">Short bio <small>(500 characters max.)</small></label>
        <textarea id="description" name="description" rows="3" maxlength="500"><?= old('description') ?></textarea>
      </fieldset>

      <label for="captcha">Anti-robot check: what is <b><?= e($captcha) ?></b>?</label>
      <input type="text" id="captcha" name="captcha" inputmode="numeric" autocomplete="off" maxlength="3">

      <button class="btn btn-primary btn-block" type="submit">Create my account</button>
    </form>
    <p class="links"><span>Already have an account? <a href="index.php?action=login">Log in</a></span></p>
  </div>
</main>
<?php include_once FRONT_INC . 'public_footer.php'; include_once FRONT_INC . 'scripts.php'; ?>
<script src="js/home-template.js?v=58"></script>
<script src="<?= so_asset('js/khotwa-orientation.js') ?>"></script>
</body>
</html>
