<?php $pageTitle = 'Mon espace'; $currentPage = 'dashboard'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php include_once FRONT_INC . 'head.php'; ?><?php if ($user->isPro()): ?><link rel="stylesheet" href="css/pro-workspace.css"><?php endif; ?></head>
<body id="top" class="">
<?php include_once FRONT_INC . 'spinner.php'; include_once FRONT_INC . 'navbar.php'; ?>
<main class="page">
  <?php render_flashes(); ?>
  <?php if ($user->isPro()): ?>
    <?php // M2 : espace professionnel (demandes, agenda, consultations)
    include __DIR__ . '/pro_workspace.php'; ?>
  <?php else: ?>
  <div class="welcome">
    <img class="avatar lg" src="<?= e(avatar_url($user->getPhoto())) ?>" alt="">
    <div>
      <h1>Bonjour, <?= e($user->getUsername()) ?></h1>
      <span class="badge badge-<?= e($user->getRole()) ?>"><?= e(role_label($user->getRole())) ?></span>
    </div>
  </div>

    <div class="grid-3">
      <a class="card link" href="index.php?action=so_space"><h3>Smart Orientation</h3><p>Autoévaluation adaptative, résultat détaillé, tendances, recommandations et évolution.</p></a>
      <a class="card link" href="index.php?action=medical_network"><h3>Trouver un professionnel</h3><p>Annuaire des professionnels et prise de rendez-vous.</p></a>
      <a class="card link" href="index.php?action=my_appointments"><h3>Mes rendez-vous</h3><p><?= (int) $workspace['pending'] ?> demande(s) en attente · <?= count($workspace['next']) ?> rendez-vous confirmé(s) à venir.</p></a>
      <a class="card link" href="index.php?action=m3_index"><h3>Mon parcours</h3><p>Objectifs, progression quotidienne, humeur et rapport de récupération.</p></a>
      <a class="card link" href="index.php?action=my_events"><h3>Mes événements</h3><p>Tes inscriptions aux événements de sensibilisation, et le calendrier.</p></a>
      <a class="card link" href="index.php?action=support_groups"><h3>Communauté</h3><p>Groupes de parole modérés, capsule du futur et « Mon futur moi ».</p></a>
      <a class="card link" href="index.php?action=academy"><h3>Academy</h3><p>Leçons courtes, quiz corrigés et mini-jeux de prévention.</p></a>
    </div>

  <section class="section-sm">
    <h2>Dernières connexions</h2>
    <?php if (!$history): ?><p class="hint">Aucune connexion enregistrée.</p><?php else: ?>
      <ul class="plain"><?php foreach ($history as $h): ?><li><?= e($h['created_at']) ?> <small>· IP <?= e($h['ip']) ?></small></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <p class="hint">Tu ne reconnais pas une connexion ? <a href="index.php?action=profile_edit">Change ton mot de passe</a>.</p>
  </section>
  <?php endif; ?>
</main>
<?php include_once FRONT_INC . 'footer.php'; include_once FRONT_INC . 'scripts.php'; ?>
</body>
</html>
