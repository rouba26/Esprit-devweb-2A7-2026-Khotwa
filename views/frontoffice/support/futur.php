<?php
$pageTitle = 'My staircase';
$supTab = 'futur';
require __DIR__ . '/_top.php';
$steps = $futur ? $futur->getEtapesList() : [];
$n = count($steps);
$doneCount = 0;
foreach ($steps as $s) { if ($s['done']) { $doneCount++; } }
// form values: POST after an error, otherwise the saved ones, otherwise empty
$vVision = $_POST ? ($_POST['vision'] ?? '') : ($futur ? (string) $futur->getVision() : '');
$vLettre = $_POST ? ($_POST['lettre'] ?? '') : ($futur ? (string) $futur->getLettre() : '');
$vDate   = $_POST ? ($_POST['date_cible'] ?? '') : ($futur ? (string) $futur->getDateCible() : '');
?>
<div class="sup-climb">
<section>
  <h1>My staircase</h1>
  <p class="mn-lead">At the top, who you want to become. Below, the small steps that lead there. This page is private.</p>
  <figure class="sup-stairs" data-stairs style="--n:<?= max(3, $n) ?>">
    <p class="or-hand sup-vision"><?= $futur && $futur->getVision() ? e((string) $futur->getVision()) : 'Write your vision, it will hang here.' ?></p>
    <ol><?php for ($i = 0; $i < max(3, $n); $i++): ?><li style="--i:<?= $i + 1 ?>"<?= !empty($steps[$i]['done']) ? ' class="on"' : '' ?>><span><?= e($steps[$i]['label'] ?? '') ?></span></li><?php endfor; ?></ol>
  </figure>
  <?php if ($n): ?><p><strong><?= $doneCount ?> of <?= $n ?></strong> <?= $n === 1 ? 'step' : 'steps' ?> climbed.</p><?php endif; ?>
  <?php if ($futur && $futur->getLettre()): ?><details class="sup-rules"><summary>I need a word from my future self</summary><p class="or-hand"><?= nl2br(e((string) $futur->getLettre())) ?></p></details><?php endif; ?>
</section>

<section class="sup-pad">
  <h2><?= $futur ? 'Change my steps' : 'Build my staircase' ?></h2>
  <?php render_errors($errors ?? []); ?>
  <form method="post" action="index.php?action=support_futur" data-validate novalidate class="sup-form">
    <?= csrf_field() ?>
    <label for="vision">My vision <span>(5 to 500 characters)</span></label>
    <textarea id="vision" name="vision" rows="3" maxlength="500" data-count placeholder="In a year, I see myself"><?= e($vVision) ?></textarea>

    <p class="sup-field-title">My steps <span>(up to <?= (int) $maxSteps ?>; tick the ones you've done)</span></p>
    <div class="sup-steps">
      <?php for ($i = 0; $i < $maxSteps; $i++):
          $label = $_POST ? ($_POST['etape_label'][$i] ?? '') : ($steps[$i]['label'] ?? '');
          $done  = $_POST ? !empty($_POST['etape_done'][$i]) : !empty($steps[$i]['done']); ?>
        <div class="sup-step-row">
          <input type="checkbox" name="etape_done[<?= $i ?>]" value="1" <?= $done ? 'checked' : '' ?> aria-label="Step <?= $i + 1 ?> done">
          <input type="text" name="etape_label[<?= $i ?>]" value="<?= e(is_string($label) ? $label : '') ?>" maxlength="100" placeholder="Step <?= $i + 1 ?>" aria-label="Step <?= $i + 1 ?>">
        </div>
      <?php endfor; ?>
    </div>

    <label for="lettre">A word from my future self, for hard days <span>(optional)</span></label>
    <textarea id="lettre" name="lettre" rows="4" maxlength="1000" data-count><?= e($vLettre) ?></textarea>

    <label for="date_cible">Target date <span>(optional)</span></label>
    <input type="date" id="date_cible" name="date_cible" min="<?= e($minDate) ?>" value="<?= e($vDate) ?>">

    <button class="btn btn-primary" type="submit">Save my staircase</button>
  </form>
  <?php if ($futur): ?>
    <form method="post" action="index.php?action=post_delete" class="sup-danger-zone" data-confirm="Permanently delete your staircase?">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $futur->getId() ?>"><input type="hidden" name="back" value="futur">
      <button class="or-link" type="submit">Delete my staircase</button>
    </form>
  <?php endif; ?>
</section>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
