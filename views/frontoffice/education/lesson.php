<?php $pageTitle=$lesson['titre']; $currentPage='academy'; ?>
<!DOCTYPE html><html lang="fr"><head><?php require FRONT_INC.'head.php'; ?></head><body id="top">
<?php require FRONT_INC.'spinner.php'; require FRONT_INC.'navbar.php'; ?>
<main class="page container">
  <p><a href="index.php?action=academy">← Retour à Academy</a></p>
  <article class="card edu-article">
    <div class="edu-meta"><span><?= e($lesson['categorie']) ?></span><span><?= e($lesson['niveau']) ?></span><span><?= (int)$lesson['vues']+1 ?> vues</span></div>
    <h1><?= e($lesson['titre']) ?></h1><p class="lead"><?= e($lesson['resume']) ?></p>
    <?php if(!empty($lesson['image'])): ?><img class="edu-cover" src="<?= e('img/uploads/'.basename($lesson['image'])) ?>" alt="Illustration de la leçon"><?php endif; ?>
    <div class="edu-content"><?= nl2br(e($lesson['contenu'])) ?></div>
    <?php if(!empty($lesson['video_url'])): ?><p><a class="btn btn-ghost" href="<?= e($lesson['video_url']) ?>" target="_blank" rel="noopener noreferrer">Voir la vidéo (nouvel onglet)</a></p><?php endif; ?>
    <?php if($quiz): ?><div class="card"><h2><?= e($quiz['titre']) ?></h2>
      <?php if(($quiz['game_type']??'questions')==='questions'): ?><p><?= (int)$quiz['score_max'] ?> questions · Seuil de réussite : <?= (int)$quiz['score_passage'] ?>/<?= max(1,(int)$quiz['score_max']) ?></p><?php else: ?><p>Activité interactive : <?= e(['chess'=>'Chess','memory'=>'Memory Match','connect4'=>'Connect Four'][$quiz['game_type']]??'Jeu') ?></p><?php endif; ?>
      <?php if(!empty($_SESSION['user_id'])): ?><a class="btn btn-primary" href="index.php?action=quiz_take&amp;id=<?= (int)$quiz['id'] ?>"><?= ($quiz['game_type']??'questions')==='questions'?'Passer le quiz':'Jouer' ?></a><?php else: ?><p>Connecte-toi pour participer.</p><a class="btn btn-primary" href="index.php?action=login">Connexion</a><?php endif; ?>
    </div><?php endif; ?>
  </article>
</main>
<?php require FRONT_INC.'footer.php'; ?><script src="js/main.js"></script>
</body></html>
