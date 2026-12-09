<?php
// Page "Paramètres" of Smart Orientation (back office)
$pageTitle = 'Smart Orientation · Paramètres du moteur';
$soAdminTab = 'settings';
$currentPage = 'orientation';
$isOrientationPage = true;

// the settings, put in groups
$groups = [
    'Niveaux d\'orientation' => ['seuil_modere', 'seuil_eleve'],
    'Moteur adaptatif' => ['min_questions', 'max_questions', 'min_par_categorie', 'seuil_approfondissement'],
    'Détection des évolutions' => ['ew_hausses_consecutives', 'ew_hausse_cumulee', 'ew_hausse_brutale', 'ew_hausse_categorie', 'ew_amelioration', 'ew_dimension_persistante', 'ew_cooldown_jours', 'ew_frequence_jours'],
    'Recommandations' => ['reco_nombre', 'reco_max_par_type'],
    'Statistiques et anonymat' => ['stat_seuil_anonymat'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php include_once BACK_INC . 'head.php'; ?>
</head>
<body>
<?php include_once BACK_INC . 'sidebar.php'; ?>
<?php include __DIR__ . '/_nav.php'; ?>
<div class="card form-card wide">
  <?php render_errors($errors); ?>
  <div class="soa-help">Les valeurs par défaut sont définies dans <code>config/orientation.php</code> ; celles enregistrées ici les remplacent sans modifier le code.
    Chaque évaluation conserve les seuils en vigueur au moment où elle a été passée : modifier un seuil ne change jamais un ancien résultat.</div>
  <form method="post" action="index.php?action=admin_so_settings"><?= csrf_field() ?>
    <?php foreach ($groups as $groupTitle => $keys): ?>
      <fieldset class="pro-fields"><legend><?= e($groupTitle) ?></legend><div class="row2">
        <?php foreach ($keys as $key):
          // each setting: [default value, minimum, maximum, label]
          $setting = SO_DEFAULT_SETTINGS[$key];
          $def = $setting[0];
          $min = $setting[1];
          $max = $setting[2];
          $label = $setting[3];

          $step = 0.5;
          if (is_int($def)) {
              $step = 1;
          }

          // saved value, or the default value
          $value = get_value($values, $key, $def); ?>
          <div><label for="<?= $key ?>"><?= e($label) ?> <small>(<?= $min ?>–<?= $max ?>, défaut <?= $def ?>)</small></label>
            <input id="<?= $key ?>" type="number" name="<?= $key ?>" min="<?= $min ?>" max="<?= $max ?>" step="<?= $step ?>" value="<?= e((string) $value) ?>" required></div>
        <?php endforeach; ?></div></fieldset>
    <?php endforeach; ?>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Enregistrer</button></div>
  </form>
</div>
<?php include_once BACK_INC . 'footer.php'; ?>
<?php include_once BACK_INC . 'scripts.php'; ?>
</body>
</html>
