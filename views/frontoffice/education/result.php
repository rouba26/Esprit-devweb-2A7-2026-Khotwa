<?php $pageTitle='Résultat du quiz'; $currentPage='academy'; $passed=$result['score'] >= $result['pass']; ?>
<!DOCTYPE html><html lang="fr"><head><?php require FRONT_INC.'head.php'; ?></head><body id="top">
<?php require FRONT_INC.'spinner.php'; require FRONT_INC.'navbar.php'; ?>
<main class="page container"><section class="card quiz-result"><p class="eyebrow">RÉSULTAT</p><h1><?= $passed?'Quiz réussi !':'Continue tes efforts' ?></h1><p class="score"><?= (int)$result['score'] ?> / <?= (int)$result['max'] ?></p><p><?= $passed?'Bravo, tu as atteint le seuil de réussite.':'Relis la leçon puis réessaie le quiz.' ?></p></section>
<h2>Correction détaillée</h2><?php foreach($result['correction'] as $i=>$c): ?><article class="card correction"><h3><?= ($i+1).'. '.e($c['question']) ?></h3><p>Ta réponse : <?= e($c['options'][$c['chosen']]??'') ?></p><p>Bonne réponse : <strong><?= e($c['options'][$c['correct']]??'') ?></strong></p><p class="<?= $c['ok']?'text-success':'text-error' ?>"><?= $c['ok']?'Bonne réponse':'Réponse incorrecte' ?></p><?php if($c['explication']!==''): ?><p><?= e($c['explication']) ?></p><?php endif; ?></article><?php endforeach; ?>
<p><a class="btn btn-primary" href="index.php?action=academy">Retour à Academy</a></p></main>
<?php require FRONT_INC.'footer.php'; ?><script src="js/main.js"></script></body></html>
