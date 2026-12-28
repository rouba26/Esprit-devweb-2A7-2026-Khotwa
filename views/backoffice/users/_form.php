<?php /* Account form. Attend : $user (null for a new account), $errors */
$get = ['username' => 'getUsername', 'email' => 'getEmail', 'ville' => 'getVille', 'telephone' => 'getTelephone', 'numero_ordre' => 'getNumeroOrdre', 'description' => 'getDescription', 'specialite' => 'getSpecialite', 'role' => 'getRole', 'horaire_debut' => 'getHoraireDebut', 'horaire_fin' => 'getHoraireFin'];
$v = []; foreach ($get as $k => $g) { $v[$k] = is_string($_POST[$k] ?? null) ? $_POST[$k] : ($user ? (string) $user->$g() : ($k === 'role' ? 'user' : '')); }
$self = $user && $user->getId() === (int) $_SESSION['user_id']; $on = $_POST ? !empty($_POST['actif']) : (!$user || (bool) $user->getActif());
$in = static fn(string $k, string $label, int $max, string $type = 'text', string $more = ''): string => '<div><label for="' . $k . '">' . $label . '</label><input type="' . $type . '" id="' . $k . '" name="' . $k . '" value="' . e($v[$k]) . '" maxlength="' . $max . '"' . $more . '></div>'; ?>
<div class="box fm">
  <?php render_errors($errors ?? []); ?>
  <?php if ($user && $user->isPro() && !$user->getValide()): ?><p class="note note-w">This professional is not approved yet. Saving this form also approves the account.</p><?php endif; ?>
  <form method="post" action="<?= $user ? ad_url('admin_user_edit', ['id' => $user->getId()]) : ad_url('admin_user_create') ?>" data-validate data-keep novalidate>
    <?= csrf_field() ?>
    <div class="g"><?= $in('username', 'Username', 50) . $in('email', 'Email', 150, 'email') ?></div>
    <div class="g">
      <div><label for="password">Password <small><?= $user ? 'leave empty to keep it' : '8 characters or more, with a letter and a number' ?></small></label><input type="password" id="password" name="password" autocomplete="new-password" data-optional="<?= $user ? 1 : 0 ?>"></div>
      <div><label for="role">Role</label><?php if ($self): ?><input type="hidden" name="role" value="admin"><input id="role" type="text" value="Administrator (you cannot change your own role)" disabled><?php else: ?><select id="role" name="role"><?= ad_options(['user' => 'Member', 'professional' => 'Professional', 'admin' => 'Administrator'], $v['role']) ?></select><?php endif; ?></div>
    </div>
    <label class="ck"><input type="checkbox" name="actif" value="1"<?= $on ? ' checked' : '' ?>> This person can log in</label>
    <fieldset data-if="role=professional"<?= $v['role'] === 'professional' ? '' : ' hidden' ?>><legend>Professional profile</legend>
      <div class="g"><div><label for="specialite">Specialty</label><select id="specialite" name="specialite"><option value="">Choose</option><?php foreach (UserController::SPECIALITES as $s): ?><option value="<?= e($s) ?>"<?= $v['specialite'] === $s ? ' selected' : '' ?>><?= e(speciality_label($s)) ?></option><?php endforeach; ?></select></div><?= $in('ville', 'City', 100) ?></div>
      <div class="g"><?= $in('telephone', 'Phone', 20, 'tel') . $in('numero_ordre', 'Registration or diploma number', 50) ?></div>
      <?php if ($user): ?><div class="g"><?php foreach (['horaire_debut' => 'Day starts at', 'horaire_fin' => 'Day ends at'] as $k => $l): ?><div><label for="<?= $k ?>"><?= $l ?></label><input type="time" id="<?= $k ?>" name="<?= $k ?>" value="<?= e(substr($v[$k], 0, 5)) ?>"></div><?php endforeach; ?></div><?php endif; ?>
      <div><label for="description">Presentation <small>500 characters at most</small></label><textarea id="description" name="description" rows="3" maxlength="500"><?= e($v['description']) ?></textarea></div>
    </fieldset>
    <div class="fm-end"><button class="btn btn-go" type="submit"><?= $user ? 'Save' : 'Add the account' ?></button><a class="btn" href="<?= ad_url('admin_users') ?>">Cancel</a></div>
  </form>
</div>
