<?php
// First page of Smart Orientation: choose the assessment
$pageTitle = 'Smart Orientation';
$logged = !empty($_SESSION['user_id']);
$isAdmin = get_value($_SESSION, 'role') === 'admin';

// small icon of each type of assessment
$modeIcons = ['alcool' => '◐', 'drogues' => '◑', 'general' => '◒', 'complet' => '◉'];
?>
<?php include __DIR__ . '/_page_top.php'; ?>
<section class="so-hero">
  <div>
    <span class="so-kicker">M1 · Smart Orientation</span>
    <h1>Un petit pas pour <em>faire le point</em>.</h1>
    <p class="so-lead">Quelques questions confidentielles, choisies au fur et à mesure selon tes réponses. Tu obtiens un résultat indicatif,
      les tendances qui ressortent, des recommandations expliquées et le suivi de ton évolution.</p>
    <ul class="so-trail">
      <li><b>1</b> Questions adaptées à toi</li><li><b>2</b> Résultat et tendances</li><li><b>3</b> Recommandations et évolution</li>
    </ul>
  </div>
  <svg class="so-hero-art" viewBox="0 0 320 260" aria-hidden="true">
    <path d="M20 230 C 90 220, 110 160, 170 150 S 260 90, 300 30" fill="none" stroke="#8EB7A0" stroke-width="10" stroke-linecap="round" stroke-dasharray="2 22"/>
    <circle cx="20" cy="230" r="14" fill="#173D36"/><circle cx="170" cy="150" r="14" fill="#D79B69"/><circle cx="300" cy="30" r="14" fill="#173D36"/>
  </svg>
</section>

<?php if ($run): ?>
  <div class="so-callout">
    <div><strong>Une évaluation est en cours</strong> (<?= so_cat($run['mode']) ?>, <?= count($run['answers']) ?> réponse(s)). Tu peux la reprendre là où tu l'as laissée.</div>
    <div class="so-row">
      <a class="btn btn-primary" href="index.php?action=so_quiz">Reprendre</a>
      <form method="post" action="index.php?action=so_cancel" data-confirm="Abandonner l'évaluation en cours ? Rien ne sera enregistré."><?= csrf_field() ?><button class="btn btn-ghost" type="submit">Abandonner</button></form>
    </div>
  </div>
<?php endif; ?>

<section class="so-section">
  <h2>Choisis ton évaluation</h2>
  <?php if ($logged && !$isAdmin): ?>
  <form method="post" action="index.php?action=so_start" class="so-modes" data-once>
    <?= csrf_field() ?>
    <?php foreach (SO_MODES as $code => $label):
      // number of questions of this type ("complet" = all the questions)
      if ($code === 'complet') {
          $n = array_sum($counts);
      } else {
          $n = (int) get_value($counts, $code, 0);
      } ?>
      <label class="so-mode <?php if ($code === 'complet') { echo 'featured'; } ?>">
        <input type="radio" name="mode" value="<?= e($code) ?>" <?php if ($code === 'complet') { echo 'checked'; } ?> <?php if (!$n) { echo 'disabled'; } ?>>
        <span class="so-mode-ic" aria-hidden="true"><?= $modeIcons[$code] ?></span>
        <strong><?= e($label) ?></strong>
        <small><?php if ($code === 'complet') { echo 'Le moteur explore chaque thème et approfondit seulement ceux qui en ont besoin.'; } else { echo 'Questionnaire centré sur ce thème, approfondi selon tes réponses.'; } ?></small>
        <small class="so-muted"><?= $n ?> question(s) disponibles · environ <?= max(2, (int) ceil(min($n, 12) * 0.4)) ?> min</small>
      </label>
    <?php endforeach; ?>
    <div class="so-row"><button class="btn btn-primary btn-lg" type="submit">Commencer <span class="arr">→</span></button>
      <span class="so-muted">Tu peux revenir en arrière ou abandonner à tout moment.</span></div>
  </form>
  <?php elseif ($isAdmin): ?>
    <p class="so-callout">Tu es connecté·e en administrateur : l'évaluation est réservée aux utilisateurs. <a href="index.php?action=admin_so">Ouvrir le Back Office M1</a></p>
  <?php else: ?>
    <div class="so-callout"><div>Pour garder tes résultats privés et suivre ton évolution, connecte-toi (un pseudonyme suffit).</div>
      <div class="so-row"><a class="btn btn-primary" href="index.php?action=login">Connexion</a><a class="btn" href="index.php?action=register">Créer un compte</a></div></div>
  <?php endif; ?>
</section>

<?php if ($last): ?>
<section class="so-section so-last">
  <div><span class="so-kicker">Ta dernière évaluation · <?= so_date($last->getCreatedAt()) ?></span>
    <h3><?= so_cat($last->getCategorie()) ?> : <?= so_pct($last->getPourcentage()) ?> <?= so_level($last->getNiveau()) ?></h3></div>
  <div class="so-row"><a class="btn" href="index.php?action=so_result&amp;id=<?= $last->getId() ?>">Revoir le résultat</a><a class="btn btn-ghost" href="index.php?action=so_space">Vue d'ensemble</a></div>
</section>
<?php endif; ?>

<section class="so-section so-grid-3">
  <article class="so-card"><h3>Adaptatif</h3><p>Le questionnaire n'est pas figé : chaque question est choisie selon tes réponses précédentes. Tu peux toujours voir pourquoi elle t'est posée.</p></article>
  <article class="so-card"><h3>Confidentiel</h3><p>Tes réponses ne sont visibles que par toi. L'équipe KHOTWA ne consulte que des statistiques anonymes, jamais tes réponses.</p></article>
  <article class="so-card"><h3>Sans jugement</h3><p>Le résultat est indicatif : il décrit des tendances déclarées, pas un diagnostic. Il sert à t'orienter vers ce qui peut t'aider.</p></article>
</section>
<?php include __DIR__ . '/_page_bottom.php'; ?>
