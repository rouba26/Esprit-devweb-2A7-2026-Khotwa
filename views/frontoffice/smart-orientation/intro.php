<?php
// First page of Smart Orientation: choose the assessment (four notebooks on a shelf)
$pageTitle = 'Smart Orientation';
$soScene = 'room';
$logged = !empty($_SESSION['user_id']);
$isAdmin = get_value($_SESSION, 'role') === 'admin';
$canStart = $logged && !$isAdmin;

// number of questions of each type ("complet" = all the questions)
$perMode = [];
foreach (SO_MODES as $code => $label) {
    if ($code === 'complet') {
        $perMode[$code] = array_sum($counts);
    } else {
        $perMode[$code] = (int) get_value($counts, $code, 0);
    }
}
?>
<?php include __DIR__ . '/_page_top.php'; ?>
<header class="or-hello">
  <h1>One small step to take stock.</h1>
  <p>A few confidential questions, chosen one by one based on your answers. You get an indicative result,
    the trends that stand out, explained recommendations and a way to follow your progress.</p>
</header>

<?php if ($run): ?>
  <div class="or-slip or-resume">
    <div><strong>An assessment is in progress</strong><span><?= so_cat($run['mode']) ?>, <?= count($run['answers']) ?> answer(s). You can pick up where you left off.</span></div>
    <div class="or-acts">
      <a class="btn btn-primary" href="index.php?action=so_quiz">Resume</a>
      <form method="post" action="index.php?action=so_cancel" data-confirm="Abandon the assessment in progress? Nothing will be saved."><?= csrf_field() ?><button class="or-link" type="submit">Abandon</button></form>
    </div>
  </div>
<?php endif; ?>

<?php if ($canStart): ?>
<div class="or-slip"><div><strong>Rather explain it yourself first?</strong> <span>Write in your own words, then confirm what we noticed.</span></div>
  <div class="or-acts"><a class="btn btn-primary" href="index.php?action=so_talk">Tell it in your own words</a><a class="or-link" href="index.php?action=so_companion">Talk with the listener</a><a class="or-link" href="index.php?action=ri_space">My journey analysis</a></div></div>
<?php endif; ?>

<section class="or-choose">
  <h2><?php if ($canStart) { echo 'Choose your notebook'; } else { echo 'Four notebooks, one for each topic'; } ?></h2>
  <?php if ($canStart): ?><form method="post" action="index.php?action=so_start" data-once><?= csrf_field() ?><?php endif; ?>
    <div class="or-shelf">
    <?php foreach (SO_MODES as $code => $label):
      $n = $perMode[$code];
      $tag = $canStart ? 'label' : 'div'; ?>
      <<?= $tag ?> class="or-nb" data-m="<?= e($code) ?>" style="--n:<?= (int) $n ?>">
        <?php if ($canStart): ?><input type="radio" name="mode" value="<?= e($code) ?>" <?php if ($code === 'complet') { echo 'checked'; } ?> <?php if (!$n) { echo 'disabled'; } ?>><?php endif; ?>
        <span class="or-vol" aria-hidden="true"><i class="or-pages"><em>Ready when you are.</em></i><span class="or-cover"><b><?= e(preg_replace('/ \(.*/', '', $label)) ?></b></span><i class="or-band"></i></span>
        <span class="or-nb-t">
          <strong><?= e($label) ?></strong>
          <?php if ($code === 'complet'): ?><em>Recommended</em><?php endif; ?>
          <small><?php if ($code === 'complet') { echo 'Explores every topic and only digs deeper where it is needed.'; } else { echo 'Focused on this topic, going deeper based on your answers.'; } ?></small>
          <small class="or-meta"><?= $n ?> questions, about <?= max(2, (int) ceil(min($n, 12) * 0.4)) ?> min</small>
        </span>
      </<?= $tag ?>>
    <?php endforeach; ?>
    </div>
  <?php if ($canStart): ?>
    <div class="or-go"><button class="btn btn-primary btn-lg" type="submit">Start the assessment</button>
      <span>You can go back or stop at any time.</span></div>
  </form>
  <?php elseif ($isAdmin): ?>
    <p class="or-slip">You are logged in as an administrator: the assessment is for users only. <a href="index.php?action=admin_so">Open the Smart Orientation back office</a></p>
  <?php else: ?>
    <div class="or-slip"><div>To keep your results private and follow your progress, log in (a username is enough).</div>
      <div class="or-acts"><a class="btn btn-primary" href="index.php?action=login">Log in</a><a class="btn" href="index.php?action=register">Create an account</a></div></div>
  <?php endif; ?>
</section>

<section class="or-before">
  <div class="or-key" aria-hidden="true"><img src="assets/orient/key.webp" width="320" height="560" alt="" loading="lazy"><b>Only you</b></div>
  <div class="or-note">
    <h2>Before you open it</h2>
    <dl>
      <dt>It adapts to you</dt><dd>Each question is chosen based on your previous answers. You can always see why it is being asked.</dd>
      <dt>It stays with you</dt><dd>Only you can see your answers. The KHOTWA team only looks at anonymous statistics.</dd>
      <dt>It does not judge</dt><dd>The result describes the trends you reported, not a diagnosis. Its purpose is to point you to what can help.</dd>
    </dl>
  </div>
  <?php if ($last): ?>
  <div class="or-slip or-last">
    <div><span>Your latest assessment, <?= so_date($last->getCreatedAt()) ?></span>
      <strong><?= so_cat($last->getCategorie()) ?>: <?= so_pct($last->getPourcentage()) ?></strong> <?= so_level($last->getNiveau()) ?></div>
    <div class="or-acts"><a class="btn" href="index.php?action=so_result&amp;id=<?= $last->getId() ?>">View the result again</a><a class="or-link" href="index.php?action=so_space">Overview</a></div>
  </div>
  <?php endif; ?>
</section>
<?php include __DIR__ . '/_page_bottom.php'; ?>
