<?php $pageTitle='Academy'; $currentPage='academy'; ?>
<!DOCTYPE html><html lang="fr"><head><?php require FRONT_INC.'head.php'; ?></head><body id="top">
<?php require FRONT_INC.'spinner.php'; require FRONT_INC.'navbar.php'; ?>
<main class="page container">
  <section class="section-sm"><p class="eyebrow">PRÉVENTION & ÉDUCATION</p><h1>Academy</h1><p class="hint">Des leçons courtes pour mieux comprendre et s’informer.</p>
  <?php /* Intégration : accès « Mes leçons » pour les professionnels et l'admin */ if (in_array($_SESSION['role'] ?? '', ['professional','admin'], true)): ?><p><a class="btn btn-ghost" href="index.php?action=lesson_mine">Mes leçons</a></p><?php endif; ?></section>
  <form method="get" class="card edu-filters">
    <input type="hidden" name="action" value="academy">
    <label>Recherche <input type="search" name="q" value="<?= e($q) ?>" placeholder="Titre ou mot-clé"></label>
    <label>Catégorie <select name="categorie"><option value="">Toutes</option><?php foreach(['alcool'=>'Alcool','drogues'=>'Drogues','tabac'=>'Tabac','sante_mentale'=>'Santé mentale','proches'=>'Aider un proche'] as $k=>$v): ?><option value="<?= e($k) ?>" <?= $category===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
    <label>Niveau <select name="niveau"><option value="">Tous</option><?php foreach(['debutant'=>'Débutant','intermediaire'=>'Intermédiaire','avance'=>'Avancé'] as $k=>$v): ?><option value="<?= e($k) ?>" <?= $level===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
    <button class="btn btn-primary" type="submit">Filtrer</button>
  </form>
  <div class="edu-grid">
  <?php if(!$lessons): ?><div class="card"><p>Aucune leçon publiée ne correspond à ta recherche.</p></div><?php endif; ?>
  <?php foreach($lessons as $l): ?><article class="card edu-card">
    <?php if(!empty($l['image'])): ?><img class="edu-cover" src="<?= e('img/uploads/'.basename($l['image'])) ?>" alt=""><?php endif; ?>
    <div class="edu-meta"><span><?= e($l['categorie']) ?></span><span><?= e($l['niveau']) ?></span></div>
    <h2><?= e($l['titre']) ?></h2><p><?= e($l['resume']) ?></p>
    <small>Par <?= e($l['auteur']) ?> · <?= (int)$l['vues'] ?> vues</small>
    <p><a class="btn btn-primary" href="index.php?action=lesson&amp;id=<?= (int)$l['id'] ?>">Lire la leçon</a></p>
  </article><?php endforeach; ?>
  </div>
</main>
<?php require FRONT_INC.'footer.php'; ?><script src="js/main.js"></script>
</body></html>
