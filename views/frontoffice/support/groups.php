<?php
$pageTitle = 'Support circles';
$supTab = 'groups';
require __DIR__ . '/_top.php';
$life = $life ?? [];
$ago = static function (?string $d): string { if (!$d) { return ''; } $n = (int) floor((strtotime('today') - strtotime(date('Y-m-d', strtotime($d)))) / 86400); return $n <= 0 ? 'today' : ($n === 1 ? 'yesterday' : ($n < 31 ? $n . ' days ago' : date('j F Y', strtotime($d)))); };
// the family circle has its own scene, two people on a sea wall, and so has alcohol, a big speech bubble that listens to a small one; every other theme has its own rug and seats; a second circle on the same theme takes a set nobody uses yet
$rugs = require __DIR__ . '/_rugs.php';
$free = array_diff(array_keys($rugs), array_map(static fn($g) => $g->getTheme(), $groups)); $used = [];
?>
<header class="sup-head"><h1>There is an empty chair</h1><p class="mn-lead">Talk, listen, or only read. Use your name or stay anonymous. The team reads what is reported, and nobody gives medical orders here.</p></header>
<?php if (!$groups): ?><p class="mn-lead">No circle is open yet. They will appear here.</p><?php endif; ?>
<div class="sup-circles">
  <?php foreach ($groups as $g): $l = $life[$g->getId()] ?? null; $k = $g->getTheme(); $held = $k === 'famille' && !isset($used['famille']); $talk = $k === 'alcool' && !isset($used['alcool']);
    if ($held || $talk) { $used[$k] = true; } else {
    if (!isset($rugs[$k]) || isset($used[$k])) { $k = $free ? array_shift($free) : (isset($rugs[$k]) ? $k : 'general'); }
    $flip = isset($used[$k]); $used[$k] = true; $set = $rugs[$k]; } ?>
    <article class="sup-circle<?= $g->isActive() ? '' : ' is-closed' ?>">
      <?php if ($held): ?><a class="sup-held" data-held="<?= so_asset('assets/scenes/comfort/moves.webp') ?>" href="index.php?action=support_group&amp;id=<?= $g->getId() ?>" tabindex="-1" aria-hidden="true"><?php foreach (['sky-0', 'sky-1', 'wall-0', 'wall-1', 'held'] as $n): ?><img class="h-<?= $n ?>" src="<?= so_asset("assets/scenes/comfort/$n.webp") ?>" alt=""><?php endforeach; ?><i class="h-glow"></i></a>
      <?php elseif ($talk): $bubble = static fn(string $n) => so_asset("assets/scenes/bubbles/$n.webp"); ?><a class="sup-talk" data-talk href="index.php?action=support_group&amp;id=<?= $g->getId() ?>" tabindex="-1" aria-hidden="true"><i style="left:14%;width:46%"></i><i class="t-near" style="left:68%;width:28%"></i><span class="t-big" style="left:0"><img src="<?= $bubble('big') ?>" width="945" height="677" alt=""><?php foreach ([29.7, 42.9, 56.1] as $x): ?><img class="t-dot" src="<?= $bubble('dot') ?>" style="left:<?= $x ?>%" alt=""><?php endforeach; ?></span><img class="t-small" src="<?= $bubble('small') ?>" width="472" height="422" style="left:62.7%" alt=""></a>
      <?php else: ?><a class="sup-rug r-<?= $k ?><?= $flip ? ' is-flip' : '' ?>" data-rug="<?= $k ?>" data-way="<?= implode(',', $set['way']) ?>" data-round="<?= $set['round'] ?>" href="index.php?action=support_group&amp;id=<?= $g->getId() ?>" tabindex="-1" aria-hidden="true"><?php foreach ($set['layers'] as $n => [$x, $y, $wide, $pw, $ph]): ?><img class="l-<?= $n ?>" src="<?= so_asset("assets/rugs/$k-$n.webp") ?>" width="<?= $pw ?>" height="<?= $ph ?>" style="left:<?= $x ?>%;top:<?= $y ?>%;width:<?= $wide ?>%" alt=""><?php endforeach; ?><i class="sup-air"></i></a><?php endif; ?>
      <div>
        <p class="or-hand"><?= e($g->themeLabel()) ?></p>
        <h2><a href="index.php?action=support_group&amp;id=<?= $g->getId() ?>"><?= e($g->getNom()) ?></a></h2>
        <p><?= e(mb_strimwidth((string) $g->getDescription(), 0, 190, '…')) ?></p>
        <p class="sup-life"><?php if ($l && $l['n']): ?><?= (int) $l['n'] ?> <?= (int) $l['n'] === 1 ? 'message' : 'messages' ?>, the last one <?= e($ago($l['last'])) ?><?php if ($g->isActive() && $l['waiting']): ?>. <strong><?= (int) $l['waiting'] ?> <?= (int) $l['waiting'] === 1 ? 'is' : 'are' ?> waiting for an answer.</strong><?php endif; ?><?php else: ?>Nobody has spoken yet.<?php endif; ?></p>
        <p class="sup-life"><?php if ($g->getAnimateurId() !== null): ?>Led by a verified professional.<?php endif; ?> <?php if (!$g->isActive()): ?>Archived, read only.<?php endif; ?></p>
        <a class="<?= $g->isActive() ? 'btn btn-primary' : 'mn-btn-soft' ?>" href="index.php?action=support_group&amp;id=<?= $g->getId() ?>"><?= $g->isActive() ? 'Take a seat' : 'Read the messages' ?></a>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<section class="or-slip"><div><strong>Worried about someone close to you?</strong><span>The circle for family and loved ones is made for you. The library also explains how to start the conversation.</span></div><a class="or-link" href="index.php?action=academy">Open the library</a></section>
<?php require __DIR__ . '/_bottom.php'; ?>
