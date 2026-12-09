<?php $pageTitle = 'Mon futur moi'; $currentPage = 'community'; ?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once FRONT_INC . 'head.php'; ?><link rel="stylesheet" href="css/support.css"></head>
<body id="top" class="">
<?php require_once FRONT_INC . 'spinner.php'; require_once FRONT_INC . 'navbar.php'; ?>
<?php
$steps = $futur ? $futur->getEtapesList() : [];
$n = count($steps);
$doneCount = 0;
foreach ($steps as $s) { if ($s['done']) { $doneCount++; } }
$pts = [];
for ($i = 0; $i < $n; $i++) { $pts[] = [$n > 1 ? (int) round(40 + $i * (520 / ($n - 1))) : 300, $i % 2 === 0 ? 85 : 35]; }
// valeurs du formulaire : POST si erreur, sinon base, sinon vide
$vVision = $_POST ? ($_POST['vision'] ?? '') : ($futur ? (string) $futur->getVision() : '');
$vLettre = $_POST ? ($_POST['lettre'] ?? '') : ($futur ? (string) $futur->getLettre() : '');
$vDate   = $_POST ? ($_POST['date_cible'] ?? '') : ($futur ? (string) $futur->getDateCible() : '');
?>
<main class="page narrow-lg">
  <?php render_flashes(); ?>
  <p><a href="index.php?action=support_groups">← Communauté</a></p>
  <div class="panel">
    <h1>Mon futur moi</h1>
    <p>Imagine qui tu veux devenir, découpe le chemin en petites étapes et coche-les une à une. Cet espace est <b>privé</b> : personne d'autre ne le voit.</p>

    <?php if ($n > 0): ?>
      <svg class="sp-path" viewBox="0 0 600 120" role="img" aria-label="Ton chemin : <?= $doneCount ?> étape(s) sur <?= $n ?>">
        <?php for ($i = 0; $i < $n - 1; $i++): $ok = $steps[$i]['done'] && $steps[$i + 1]['done']; ?>
          <line x1="<?= $pts[$i][0] ?>" y1="<?= $pts[$i][1] ?>" x2="<?= $pts[$i + 1][0] ?>" y2="<?= $pts[$i + 1][1] ?>"
                stroke="<?= $ok ? '#D79B69' : '#d9d2c3' ?>" stroke-width="5" stroke-linecap="round"<?= $ok ? '' : ' stroke-dasharray="1 10"' ?>/>
        <?php endfor; ?>
        <?php foreach ($pts as $i => $pt): $d = $steps[$i]['done']; ?>
          <circle cx="<?= $pt[0] ?>" cy="<?= $pt[1] ?>" r="15" fill="<?= $d ? '#D79B69' : '#E9DCC8' ?>" stroke="#173D36" stroke-width="2.5"/>
          <text x="<?= $pt[0] ?>" y="<?= $pt[1] + 5 ?>" text-anchor="middle" font-size="14" font-weight="700" fill="#173D36"><?= $i + 1 ?></text>
        <?php endforeach; ?>
      </svg>
      <p class="hint"><?= $doneCount ?> étape(s) franchie(s) sur <?= $n ?>. Chaque pas compte, même petit.</p>
      <?php if ($futur->getLettre()): ?>
        <details><summary><b>J'ai besoin d'un mot de mon futur moi</b></summary><p><?= nl2br(e((string) $futur->getLettre())) ?></p></details>
      <?php endif; ?>
    <?php endif; ?>

    <?php render_errors($errors ?? []); ?>
    <form method="post" action="index.php?action=support_futur" data-validate novalidate>
      <?= csrf_field() ?>
      <label for="vision">Ma vision <small>(5 à 500 caractères)</small></label>
      <textarea id="vision" name="vision" rows="3" maxlength="500" data-count><?= e($vVision) ?></textarea>

      <label>Mes étapes <small>(jusqu'à <?= (int) $maxSteps ?>, coche celles que tu as franchies)</small></label>
      <div>
        <?php for ($i = 0; $i < $maxSteps; $i++):
            $label = $_POST ? ($_POST['etape_label'][$i] ?? '') : ($steps[$i]['label'] ?? '');
            $done  = $_POST ? !empty($_POST['etape_done'][$i]) : !empty($steps[$i]['done']); ?>
          <div class="sp-step-row">
            <input type="checkbox" name="etape_done[<?= $i ?>]" value="1" <?= $done ? 'checked' : '' ?> aria-label="Étape <?= $i + 1 ?> franchie">
            <input type="text" name="etape_label[<?= $i ?>]" value="<?= e(is_string($label) ? $label : '') ?>" maxlength="100" placeholder="Étape <?= $i + 1 ?>">
          </div>
        <?php endfor; ?>
      </div>

      <label for="lettre">Un mot de mon futur moi, pour les jours difficiles <small>(facultatif)</small></label>
      <textarea id="lettre" name="lettre" rows="4" maxlength="1000" data-count><?= e($vLettre) ?></textarea>

      <label for="date_cible">Date visée <small>(facultatif)</small></label>
      <input type="date" id="date_cible" name="date_cible" min="<?= e($minDate) ?>" value="<?= e($vDate) ?>">

      <button class="btn btn-primary btn-block" type="submit">Enregistrer</button>
    </form>

    <?php if ($futur): ?>
      <form method="post" action="index.php?action=post_delete" class="inline-form" data-confirm="Supprimer définitivement ton futur moi ?">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $futur->getId() ?>"><input type="hidden" name="back" value="futur">
        <button class="btn btn-sm btn-danger" type="submit">Supprimer mon futur moi</button>
      </form>
    <?php endif; ?>
  </div>
</main>
<?php require_once FRONT_INC . 'footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
<script src="js/support.js"></script>
</body>
</html>
