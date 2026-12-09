<?php
// Form to add or change an account (used by create.php and edit.php)
// $user = the account to change (null when we add a new one)
$editing = $user !== null;

if (!isset($errors)) {
    $errors = [];
}

// values of the fields: the saved values of the account...
$formValues = [
    'username' => '',
    'email' => '',
    'ville' => '',
    'telephone' => '',
    'numero_ordre' => '',
    'description' => '',
    'specialite' => '',
    'role' => 'user',
];
if ($user) {
    $formValues['username'] = $user->getUsername();
    $formValues['email'] = $user->getEmail();
    $formValues['ville'] = $user->getVille();
    $formValues['telephone'] = $user->getTelephone();
    $formValues['numero_ordre'] = $user->getNumeroOrdre();
    $formValues['description'] = $user->getDescription();
    $formValues['specialite'] = $user->getSpecialite();
    $formValues['role'] = $user->getRole();
}
// ...or what the admin typed (when the form had an error)
foreach ($formValues as $key => $value) {
    if (isset($_POST[$key])) {
        $formValues[$key] = $_POST[$key];
    }
}
$role = $formValues['role'];

// checkbox "Compte actif"
if ($_POST) {
    $checked = !empty($_POST['actif']);
} elseif ($user) {
    $checked = (bool) $user->getActif();
} else {
    $checked = true;
}

// working hours (only when we change a professional)
if ($editing) {
    $horaireDebut = substr((string) $user->getHoraireDebut(), 0, 5);
    if (isset($_POST['horaire_debut'])) {
        $horaireDebut = $_POST['horaire_debut'];
    }
    $horaireFin = substr((string) $user->getHoraireFin(), 0, 5);
    if (isset($_POST['horaire_fin'])) {
        $horaireFin = $_POST['horaire_fin'];
    }
}

// the admin is changing his own account
$self = $editing && $user->getId() === (int) $_SESSION['user_id'];

// link of the form
if ($editing) {
    $formAction = 'admin_user_edit&amp;id=' . $user->getId();
} else {
    $formAction = 'admin_user_create';
}
?>
<div class="card panel form-card">
  <?php render_errors($errors); ?>
  <form method="post" action="index.php?action=<?= $formAction ?>" data-validate novalidate>
    <?= csrf_field() ?>
    <div class="row2">
      <div><label for="username">Pseudo</label><input type="text" id="username" name="username" value="<?= e($formValues['username']) ?>" maxlength="50"></div>
      <div><label for="email">E-mail</label><input type="email" id="email" name="email" value="<?= e($formValues['email']) ?>" maxlength="150"></div>
    </div>
    <div class="row2">
      <div><label for="password">Mot de passe <?php if ($editing) { echo '<small>(laisser vide pour ne pas changer)</small>'; } ?></label>
        <input type="password" id="password" name="password" autocomplete="new-password"  data-optional="<?php if ($editing) { echo '1'; } else { echo '0'; } ?>"></div>
      <div><label for="role">Rôle</label>
        <select id="role" name="role" data-role-select <?php if ($self) { echo 'data-locked'; } ?>>
          <?php foreach (['user', 'professional', 'admin'] as $r): ?><option value="<?= $r ?>" <?php if ($role === $r) { echo 'selected'; } ?>><?= e(role_label($r)) ?></option><?php endforeach; ?></select>
        <?php if ($self): ?><small>Tu ne peux pas modifier ton propre rôle.</small><?php endif; ?></div>
    </div>
    <label class="check"><input type="checkbox" name="actif" value="1" <?php if ($checked) { echo 'checked'; } ?>> Compte actif (décoche pour bloquer)</label>

    <fieldset class="pro-fields" data-pro-fields <?php if ($role !== 'professional') { echo 'hidden'; } ?>>
      <legend>Profil professionnel</legend>
      <div class="row2">
        <div><label for="specialite">Spécialité</label><select id="specialite" name="specialite"><option value="">Choisir…</option>
          <?php foreach (UserController::SPECIALITES as $s): ?><option <?php if ($formValues['specialite'] === $s) { echo 'selected'; } ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
        <div><label for="ville">Ville</label><input type="text" id="ville" name="ville" value="<?= e($formValues['ville']) ?>" maxlength="100"></div>
      </div>
      <div class="row2">
        <div><label for="telephone">Téléphone</label><input type="tel" id="telephone" name="telephone" value="<?= e($formValues['telephone']) ?>" maxlength="20"></div>
        <div><label for="numero_ordre">N° d'ordre / diplôme</label><input type="text" id="numero_ordre" name="numero_ordre" value="<?= e($formValues['numero_ordre']) ?>" maxlength="50"></div>
      </div>
      <?php if ($editing): ?>
      <div class="row2">
        <div><label for="horaire_debut">Début de journée</label><input type="time" id="horaire_debut" name="horaire_debut" value="<?= e($horaireDebut) ?>"></div>
        <div><label for="horaire_fin">Fin de journée</label><input type="time" id="horaire_fin" name="horaire_fin" value="<?= e($horaireFin) ?>"></div>
      </div>
      <?php endif; ?>
      <label for="description">Présentation</label><textarea id="description" name="description" rows="3" maxlength="500"><?= e($formValues['description']) ?></textarea>
    </fieldset>

    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?php if ($editing) { echo 'Enregistrer'; } else { echo 'Créer le compte'; } ?></button>
      <a class="btn btn-ghost" href="index.php?action=admin_users">Annuler</a>
    </div>
  </form>
</div>
