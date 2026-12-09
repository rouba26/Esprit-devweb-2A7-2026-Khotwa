<?php
$pageTitle = 'Inscription';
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
<html lang="fr">
<head><?php include_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="">
<?php include_once FRONT_INC . 'spinner.php'; include_once FRONT_INC . 'navbar.php'; ?>
<main class="page narrow">
  <div class="panel">
    <h1>Créer mon compte</h1>
    <?php render_errors($errors); ?>
    <form method="post" action="index.php?action=register" data-validate novalidate>
      <?= csrf_field() ?>
      <div class="seg">
        <label><input type="radio" name="type" value="user" <?php if ($type === 'user') { echo 'checked'; } ?> data-type-switch> Je cherche de l'aide</label>
        <label><input type="radio" name="type" value="professional" <?php if ($type === 'professional') { echo 'checked'; } ?> data-type-switch> Je suis professionnel(le)</label>
      </div>

      <label for="username">Pseudo <small>(pas besoin de ton vrai nom)</small></label>
      <input type="text" id="username" name="username" value="<?= old('username') ?>" autocomplete="username" maxlength="50">
      <label for="email">Adresse e-mail</label>
      <input type="email" id="email" name="email" value="<?= old('email') ?>" autocomplete="email" maxlength="150">
      <label for="password">Mot de passe <small>(8 caractères min., une lettre et un chiffre)</small></label>
      <div class="pw"><input type="password" id="password" name="password" autocomplete="new-password" data-strength><button type="button" class="pw-toggle" data-pw-toggle>Voir</button></div>
      <div class="strength" id="strength"><i></i></div>
      <label for="password_confirm">Confirmer le mot de passe</label>
      <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password">

      <fieldset class="pro-fields" data-pro-fields <?php if ($type !== 'professional') { echo 'hidden'; } ?>>
        <legend>Ton profil professionnel</legend>
        <p class="hint">Ces informations sont vérifiées par l'équipe avant la validation de ton compte.</p>
        <label for="specialite">Spécialité</label>
        <select id="specialite" name="specialite">
          <option value="">Choisir…</option>
          <?php foreach (UserController::SPECIALITES as $s): ?>
            <option <?php if ($specialite === $s) { echo 'selected'; } ?>><?= e($s) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="row2">
          <div><label for="ville">Ville</label><input type="text" id="ville" name="ville" value="<?= old('ville') ?>" maxlength="100"></div>
          <div><label for="telephone">Téléphone</label><input type="tel" id="telephone" name="telephone" value="<?= old('telephone') ?>" maxlength="20"></div>
        </div>
        <label for="numero_ordre">Numéro d'ordre / diplôme</label>
        <input type="text" id="numero_ordre" name="numero_ordre" value="<?= old('numero_ordre') ?>" maxlength="50">
        <label for="description">Présentation courte <small>(500 caractères max.)</small></label>
        <textarea id="description" name="description" rows="3" maxlength="500"><?= old('description') ?></textarea>
      </fieldset>

      <label for="captcha">Anti-robot : combien font <b><?= e($captcha) ?></b> ?</label>
      <input type="text" id="captcha" name="captcha" inputmode="numeric" autocomplete="off" maxlength="3">

      <button class="btn btn-primary btn-block" type="submit">Créer mon compte</button>
    </form>
    <p class="links"><span>Déjà inscrit(e) ? <a href="index.php?action=login">Se connecter</a></span></p>
  </div>
</main>
<?php include_once FRONT_INC . 'footer.php'; include_once FRONT_INC . 'scripts.php'; ?>
</body>
</html>
