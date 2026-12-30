<?php /* Attend : $group (null for a new one), $errors, $animateurs */
ad_open($group ? 'Edit “' . $group->getNom() . '”' : 'Add a circle', '', [], ['Circles', ad_url('admin_support_groups')]);
$v = static fn(string $k, string $g, string $d = ''): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : ($group ? (string) $group->$g() : $d); ?>
<div class="box fm"><?php render_errors($errors ?? []); ?>
  <form method="post" data-keep action="<?= $group ? ad_url('admin_support_group_edit', ['id' => $group->getId()]) : ad_url('admin_support_group_create') ?>"><?= csrf_field() ?>
    <div><label for="nom">Name</label><input id="nom" name="nom" value="<?= e($v('nom', 'getNom')) ?>" maxlength="100" required></div>
    <div><label for="description">Description <small>10 to 1000 characters</small></label><textarea id="description" name="description" rows="4" maxlength="1000" required><?= e($v('description', 'getDescription')) ?></textarea></div>
    <div class="g"><div><label for="theme">Theme</label><select id="theme" name="theme"><?= ad_options(SupportGroupModel::THEMES, $v('theme', 'getTheme', 'general')) ?></select></div><div><label for="statut">State</label><select id="statut" name="statut"><?= ad_options(['actif' => 'Open', 'archive' => 'Archived, read only'], $v('statut', 'getStatut', 'actif')) ?></select></div></div>
    <div><label for="animateur_id">Led by <small>optional, an approved professional</small></label><select id="animateur_id" name="animateur_id"><option value="0">Nobody</option><?php foreach ($animateurs as $a): ?><option value="<?= (int) $a['id'] ?>"<?= (int) $v('animateur_id', 'getAnimateurId') === (int) $a['id'] ? ' selected' : '' ?>><?= e($a['username']) ?>, <?= e(speciality_label($a['specialite'])) ?></option><?php endforeach; ?></select></div>
    <div><label for="regles">Rules of the circle <small>optional</small></label><textarea id="regles" name="regles" rows="4" maxlength="1000"><?= e($v('regles', 'getRegles')) ?></textarea></div>
    <div class="fm-end"><button class="btn btn-go" type="submit"><?= $group ? 'Save' : 'Add the circle' ?></button><a class="btn" href="<?= ad_url('admin_support_groups') ?>">Cancel</a></div>
  </form></div>
<?php ad_close(); ?>
