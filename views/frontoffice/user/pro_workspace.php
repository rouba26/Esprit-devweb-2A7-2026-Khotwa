<div class="pw">
  <header class="pw-hero">
    <div class="pw-orbit" aria-hidden="true"><i></i><i></i><i></i><svg viewBox="0 0 160 160"><path d="M15 80h35l14-30 20 65 17-35h44" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg></div>
    <div class="pw-identity"><img src="<?= e(avatar_url($user->getPhoto())) ?>" alt=""><span>ESPACE PROFESSIONNEL · <?= e(date('d/m/Y')) ?></span></div>
    <h1>Bonjour, <?= e($user->getUsername()) ?>.</h1><p>Chaque consultation est un nouveau pas vers le mieux-être.</p>
    <a href="index.php?action=professional_agenda" class="pw-cta">Organiser ma journée <span>↗</span></a>
  </header>
  <div class="pw-stats">
    <?php foreach ([['pending','Demandes en attente','◷','professional_appointments'],['today','Consultations confirmées aujourd’hui','✦','professional_agenda'],['completed','Consultations terminées','✓','professional_appointments']] as [$key,$label,$symbol,$route]): ?>
    <a class="pw-stat" href="index.php?action=<?= e($route) ?>"><span class="pw-symbol"><?= e($symbol) ?></span><strong><?= (int)$workspace[$key] ?></strong><span><?= e($label) ?></span><span class="pw-arrow">↗</span></a>
    <?php endforeach; ?>
  </div>
  <div class="pw-layout">
    <section class="pw-panel"><div class="pw-heading"><div><small>01 / MON TEMPS</small><h2>À venir</h2></div><a href="index.php?action=professional_agenda">Agenda ↗</a></div>
    <?php if (!$workspace['next']): ?><div class="pw-empty"><span>◷</span><h3>Un peu d’espace dans votre journée</h3><p>Aucune consultation confirmée à venir.</p></div><?php else: ?><div class="pw-timeline"><?php foreach ($workspace['next'] as $rdv): ?><div class="pw-event"><div class="pw-date"><strong><?= e(date('d', strtotime($rdv['date_rdv']))) ?></strong><small><?= e(date('m/Y', strtotime($rdv['date_rdv']))) ?></small></div><div><h3><?= $rdv['mode'] === 'en_ligne' ? 'Consultation en ligne' : 'Consultation au cabinet' ?></h3><p><?= e(substr($rdv['heure'],0,5)) ?> · Confirmé</p></div></div><?php endforeach; ?></div><?php endif; ?>
    </section>
    <section class="pw-panel pw-actions"><small>02 / MON CABINET</small><h2>Votre espace, vos outils</h2>
    <?php foreach ([['◎','Mon profil','Informations professionnelles et localisation du cabinet','profile_edit'],['✉','Mes rendez-vous','Demandes, calendrier et disponibilités','professional_appointments'],['▤','Mes consultations','Créer et gérer les comptes rendus','my_consultations']] as [$symbol,$label,$desc,$route]): ?><a href="index.php?action=<?= e($route) ?>"><span class="pw-symbol"><?= e($symbol) ?></span><span><strong><?= e($label) ?></strong><small><?= e($desc) ?></small></span><span>↗</span></a><?php endforeach; ?>
    </section>
  </div>
  <details class="pw-security"><summary> <span>♧ &nbsp; Sécurité du compte</span><span>Dernières connexions</span></summary><?php if (!$history): ?><p>Aucune connexion enregistrée.</p><?php else: ?><ul class="plain"><?php foreach ($history as $h): ?><li><?= e($h['created_at']) ?> · IP <?= e($h['ip']) ?></li><?php endforeach; ?></ul><?php endif; ?><p>Connexion inconnue ? <a href="index.php?action=profile_edit">Modifier mon mot de passe</a></p></details>
</div>
