<?php /* Attend : $values, $errors */
ad_open('Settings', 'How a result is calculated. Each assessment keeps the settings it was made with, so past results never change.');
$groups = ['Levels' => ['seuil_modere', 'seuil_eleve'], 'Number of questions' => ['min_questions', 'max_questions', 'min_par_categorie', 'seuil_approfondissement'],
    'Changes over time' => ['ew_hausses_consecutives', 'ew_hausse_cumulee', 'ew_hausse_brutale', 'ew_hausse_categorie', 'ew_amelioration', 'ew_dimension_persistante', 'ew_cooldown_jours', 'ew_frequence_jours'],
    'Suggestions' => ['reco_nombre', 'reco_max_par_type'], 'Privacy' => ['stat_seuil_anonymat']]; ?>
<div class="box fm"><?php render_errors($errors); ?>
  <form method="post" data-keep action="<?= ad_url('admin_so_settings') ?>"><?= csrf_field() ?>
    <?php foreach ($groups as $title => $keys): ?><fieldset><legend><?= e($title) ?></legend><div class="g"><?php foreach ($keys as $key): [$def, $min, $max, $label] = SO_DEFAULT_SETTINGS[$key]; ?>
      <div><label for="<?= $key ?>"><?= e($label) ?> <small><?= $min === $max ? 'fixed' : "$min to $max, usually $def" ?></small></label><input id="<?= $key ?>" type="number" name="<?= $key ?>" min="<?= $min ?>" max="<?= $max ?>" step="<?= is_int($def) ? 1 : 0.5 ?>" value="<?= e((string) ($values[$key] ?? $def)) ?>" required<?= $min === $max ? ' readonly' : '' ?>></div><?php endforeach; ?></div></fieldset><?php endforeach; ?>
    <div class="fm-end"><button class="btn btn-go" type="submit">Save the settings</button></div>
  </form></div>
<?php ad_close(); ?>
