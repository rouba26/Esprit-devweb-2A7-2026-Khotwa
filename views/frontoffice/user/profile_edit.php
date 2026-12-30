<?php
$pageTitle = 'Edit my profile';
$currentPage = 'profile';
$homeLook = true;
$place = 'home';

// lists of errors (empty the first time)
if (!isset($errors)) {
    $errors = [];
}
if (!isset($pwdErrors)) {
    $pwdErrors = [];
}

// chosen speciality: what the user typed (after an error), or the saved one
$specialite = $user->getSpecialite();
if (isset($_POST['specialite'])) {
    $specialite = $_POST['specialite'];
}

// saved values (empty text when there is no value)
$ville = (string) $user->getVille();
$telephone = (string) $user->getTelephone();
$numeroOrdre = (string) $user->getNumeroOrdre();
$description = (string) $user->getDescription();
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="acct pl pl-home">
<?php include_once FRONT_INC . 'public_nav.php'; ?>
<main class="hm pe" id="main">
  <?php render_flashes(); ?>
  <header class="pe-head">
    <a class="or-link" href="index.php?action=profile">Back to my profile</a>
    <h1>Edit my profile</h1>
    <?php $peOpen = $pwdErrors ? 'pe-password' : 'pe-info'; ?>
    <div class="pe-tabs" role="tablist" aria-label="Profile settings" data-pe-tabs data-open="<?= $peOpen ?>">
      <button type="button" role="tab" id="tab-pe-info" aria-controls="pe-info">My information</button>
      <button type="button" role="tab" id="tab-pe-password" aria-controls="pe-password">Password</button>
      <button type="button" role="tab" id="tab-pe-delete" aria-controls="pe-delete" class="pe-tab-danger">Delete account</button>
    </div>
  </header>

  <section class="pe-card" id="pe-info" role="tabpanel" aria-labelledby="tab-pe-info">
    <div class="pe-card-title"><div><h2>My information</h2><p>How you appear on KHOTWA.</p></div></div>
    <?php render_errors($errors); ?>
    <form method="post" action="index.php?action=profile_edit" enctype="multipart/form-data" data-validate novalidate>
      <?= csrf_field() ?>
      <div class="pe-photo">
        <div class="pf-avatar"><img src="<?= e(avatar_url($user->getPhoto())) ?>" alt="" data-photo-preview></div>
        <div>
          <button class="pe-file" type="button" data-open-avatars aria-haspopup="dialog">Choose a new photo</button>
          <input class="pe-file-input" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" data-photo-input tabindex="-1" aria-label="Upload my own photo">
          <input type="hidden" name="avatar_icon" value="" data-avatar-icon>
          <small class="pe-hint" data-photo-name>Pick a KHOTWA icon or upload your own photo</small>
          <?php if ($user->getPhoto()): ?><label class="pe-check"><input type="checkbox" name="remove_photo" value="1"> Remove my photo</label><?php endif; ?>
        </div>
      </div>
      <dialog class="av-dialog" data-avatar-dialog aria-labelledby="av-title">
        <div class="av-head"><h2 id="av-title">Choose your profile picture</h2><button type="button" class="av-close" data-avatar-close aria-label="Close">×</button></div>
        <p class="av-lead">Pick one of the KHOTWA icons, or upload your own photo.</p>
        <div class="av-grid" role="radiogroup" aria-label="Profile icons">
          <?php for ($n = 1; $n <= 20; $n++): ?>
            <button type="button" class="av-item" role="radio" aria-checked="false" data-avatar="<?= $n ?>" aria-label="Icon <?= $n ?>"><img src="img/avatars/avatar-<?= $n ?>.webp" alt="" width="96" height="96" loading="lazy"></button>
          <?php endfor; ?>
          <button type="button" class="av-item av-upload" data-avatar-upload><span aria-hidden="true">+</span>Upload my own photo</button>
        </div>
        <div class="av-foot"><button type="button" class="btn btn-primary" data-avatar-use disabled>Use this picture</button><button type="button" class="pf-link av-cancel" data-avatar-close>Cancel</button></div>
      </dialog>
      <div class="pe-grid">
        <div class="pe-field"><label for="username">Username</label>
          <input type="text" id="username" name="username" value="<?= old('username', $user->getUsername()) ?>" maxlength="50"></div>
        <div class="pe-field"><label for="email">Email address</label>
          <input type="email" id="email" name="email" value="<?= old('email', $user->getEmail()) ?>" maxlength="150"></div>
      </div>
      <?php if ($user->isPro()): ?>
        <div class="pe-pro" role="group" aria-labelledby="pe-pro-title"><h3 id="pe-pro-title">Professional profile</h3>
          <div class="pe-grid">
            <div class="pe-field"><label for="specialite">Specialty</label>
              <select id="specialite" name="specialite"><?php foreach (UserController::SPECIALITES as $s): ?>
                <option value="<?= e($s) ?>" <?php if ($specialite === $s) { echo 'selected'; } ?>><?= e(speciality_label($s)) ?></option><?php endforeach; ?></select></div>
            <div class="pe-field"><label for="numero_ordre">Registration / diploma number</label>
              <input type="text" id="numero_ordre" name="numero_ordre" value="<?= old('numero_ordre', $numeroOrdre) ?>" maxlength="50"></div>
            <div class="pe-field"><label for="ville">City</label><input type="text" id="ville" name="ville" value="<?= old('ville', $ville) ?>" maxlength="100"></div>
            <div class="pe-field"><label for="telephone">Phone</label><input type="tel" id="telephone" name="telephone" value="<?= old('telephone', $telephone) ?>" maxlength="20"></div>
            <div class="pe-field"><label for="horaire_debut">Start of day</label><input type="time" id="horaire_debut" name="horaire_debut" value="<?= old('horaire_debut', substr((string) $user->getHoraireDebut(), 0, 5)) ?>"></div>
            <div class="pe-field"><label for="horaire_fin">End of day</label><input type="time" id="horaire_fin" name="horaire_fin" value="<?= old('horaire_fin', substr((string) $user->getHoraireFin(), 0, 5)) ?>"></div>
          </div>
          <div class="pe-field"><label for="description">About</label>
            <textarea id="description" name="description" rows="4" maxlength="500"><?= old('description', $description) ?></textarea></div>
        </div>
      <?php endif; ?>
      <div class="pe-actions"><button class="btn btn-primary" type="submit">Save my information</button><a class="or-link" href="index.php?action=profile">Cancel</a></div>
    </form>
  </section>

  <section class="pe-card" id="pe-password" role="tabpanel" aria-labelledby="tab-pe-password">
    <div class="pe-card-title"><div><h2>Change my password</h2><p>At least 8 characters, with one letter and one number.</p></div></div>
    <?php render_errors($pwdErrors); ?>
    <form method="post" action="index.php?action=password" data-validate novalidate>
      <?= csrf_field() ?>
      <div class="pe-field"><label for="old_password">Current password</label>
        <input type="password" id="old_password" name="old_password" autocomplete="current-password"></div>
      <div class="pe-grid">
        <div class="pe-field"><label for="password">New password</label>
          <div class="pw"><input type="password" id="password" name="password" autocomplete="new-password" data-strength><button type="button" class="pw-toggle" data-pw-toggle>Show</button></div>
          <div class="strength" id="strength"><i></i></div></div>
        <div class="pe-field"><label for="password_confirm">Confirm the new password</label>
          <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password"></div>
      </div>
      <div class="pe-actions"><button class="btn btn-primary" type="submit">Change my password</button></div>
    </form>
  </section>

  <section class="pe-card pe-danger" id="pe-delete" role="tabpanel" aria-labelledby="tab-pe-delete">
    <div class="pe-card-title"><div><h2>Delete my account</h2><p>This action is <b>permanent</b>: your account and your data will be erased.</p></div></div>
    <form method="post" action="index.php?action=delete_account" data-validate novalidate data-confirm="Permanently delete your account?">
      <?= csrf_field() ?>
      <div class="pe-field"><label for="del_pw">Confirm with your password</label>
        <input type="password" id="del_pw" name="password" autocomplete="current-password"></div>
      <div class="pe-actions"><button class="btn btn-danger" type="submit">Delete my account</button></div>
    </form>
  </section>
</main>
<?php include_once FRONT_INC . 'public_footer.php'; include_once FRONT_INC . 'scripts.php'; ?>
<script src="js/home-template.js?v=58"></script>
</body>
</html>
