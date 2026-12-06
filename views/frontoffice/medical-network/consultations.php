<?php
$pageTitle='Mes consultations'; $currentPage='consultations';
?>
<!DOCTYPE html><html lang="fr"><head><?php require_once FRONT_INC.'head.php'; ?><link rel="stylesheet" href="css/medical-premium.css"></head><body>
<?php require_once FRONT_INC.'spinner.php'; require_once FRONT_INC.'navbar.php'; ?>
<main class="page kh-medical">
<?php render_flashes(); ?>
<section class="ux-hero"><small>ESPACE PROFESSIONNEL</small><h1>Mes consultations</h1><p>Gérez les comptes rendus associés à vos rendez-vous terminés.</p><a class="btn btn-primary" href="index.php?action=consultation_new">+ Nouvelle consultation</a></section>
<div class="card panel"><h2>Comptes rendus médicaux</h2>
<?php if (!$consultations): ?><p>Aucune consultation enregistrée pour le moment.</p><?php else: ?>
<div class="table-responsive"><table><thead><tr><th>Patient</th><th>Rendez-vous</th><th>Motif</th><th>Date consultation</th><th>Actions</th></tr></thead><tbody>
<?php foreach($consultations as $c): ?><tr><td><?= e($c['patient_name']) ?></td><td><?= e($c['date_rdv'].' '.substr($c['heure'],0,5)) ?></td><td><?= e($c['motif']) ?></td><td><?= e($c['date_consultation']) ?></td><td><a class="btn btn-ghost" href="index.php?action=consultation_edit&id=<?= (int)$c['id'] ?>">Modifier</a> <form method="post" action="index.php?action=consultation_delete" style="display:inline" onsubmit="return confirm('Supprimer ce compte rendu ?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn btn-danger" type="submit">Supprimer</button></form></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></div></main>
<?php require_once FRONT_INC.'scripts.php'; ?></body></html>
