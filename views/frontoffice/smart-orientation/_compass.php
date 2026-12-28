<?php
// The compass of a result: the needle turns to the score (0% left, 100% right).
// Data: $compassOf (AssessmentModel). The three zones use the thresholds saved with the assessment.
$cPct = max(0, min(100, $compassOf->getPourcentage()));
$cPoint = function (float $pct, float $r): string {
    $a = deg2rad(-210 + 2.4 * $pct);
    return round(cos($a) * $r, 2) . ' ' . round(sin($a) * $r, 2);
};
$cArc = function (float $from, float $to, float $r) use ($cPoint): string {
    return 'M' . $cPoint($from, $r) . 'A' . $r . ' ' . $r . ' 0 ' . (($to - $from) * 2.4 > 180 ? 1 : 0) . ' 1 ' . $cPoint($to, $r);
};
$cZones = [
    ['faible', 0, $compassOf->getSeuilModere()],
    ['modere', $compassOf->getSeuilModere(), $compassOf->getSeuilEleve()],
    ['eleve', $compassOf->getSeuilEleve(), 100],
];
?>
<div class="or-compass or-live" style="--a:<?= round(-120 + 2.4 * $cPct, 1) ?>deg" role="img" aria-label="Overall score <?= so_pct($cPct) ?>, level <?= e(SO_NIVEAUX[$compassOf->getNiveau()]) ?>">
  <img src="assets/orient/compass.webp" width="760" height="867" alt="">
  <svg viewBox="-100 -100 200 200" aria-hidden="true">
    <?php foreach ($cZones as $z): ?>
      <path class="z-<?= $z[0] ?>" d="<?= $cArc($z[1] + 0.8, $z[2] - 0.8, 83) ?>"/>
      <path id="cz-<?= $z[0] ?>" d="<?= $cArc($z[1], $z[2], 66) ?>" fill="none"/>
      <text><textPath href="#cz-<?= $z[0] ?>" startOffset="50%"><?= e(SO_NIVEAUX[$z[0]]) ?></textPath></text>
    <?php endforeach; ?>
    <?php for ($t = 0; $t <= 100; $t += 5): ?><path class="tick" d="M<?= $cPoint($t, 77) ?>L<?= $cPoint($t, $t % 25 ? 74.5 : 72) ?>"/><?php endfor; ?>
  </svg>
  <i></i>
</div>
