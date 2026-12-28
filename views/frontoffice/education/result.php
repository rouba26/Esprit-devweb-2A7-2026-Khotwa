<?php
$pageTitle = 'Quiz result';
$eduTab = 'academy';
require __DIR__ . '/_top.php';
$passed = $result['score'] >= $result['pass'];
$pct = $result['max'] ? (int) round($result['score'] / $result['max'] * 100) : 0;
?>
<section class="lb-result">
  <p class="lb-stamp<?= $passed ? ' is-pass' : '' ?>"><strong><?= (int) $result['score'] ?>/<?= (int) $result['max'] ?></strong><span><?= $passed ? 'Passed' : 'Not yet' ?></span></p>
  <div><h1><?= $passed ? 'You remember it well' : 'Nearly there' ?></h1>
    <p class="mn-lead"><?= $passed ? 'The book is stamped on your library card.' : 'You need ' . (int) $result['pass'] . ' right answers to pass. Read the lesson again and come back when you want.' ?></p>
    <div class="or-acts">
      <?php if (!empty($result['lesson_id'])): ?><a class="btn btn-primary" href="index.php?action=<?= $passed ? 'academy_progress' : 'lesson&amp;id=' . (int) $result['lesson_id'] ?>"><?= $passed ? 'See my library card' : 'Read the lesson again' ?></a><?php endif; ?>
      <?php if (!empty($result['quiz_id'])): ?><a class="or-link" href="index.php?action=quiz_take&amp;id=<?= (int) $result['quiz_id'] ?>">Try the quiz again</a><?php endif; ?>
      <a class="or-link" href="index.php?action=academy">Back to the shelves</a></div></div>
</section>

<section class="edu-corrections">
  <h2>Corrections</h2>
  <?php foreach ($result['correction'] as $i => $c): ?>
    <article class="edu-correction <?= $c['ok'] ? 'is-ok' : 'is-ko' ?>">
      <h3><?= e($c['question']) ?></h3>
      <p class="edu-verdict"><?= $c['ok'] ? 'Right' : 'Not this one' ?></p>
      <?php if (!$c['ok']): ?><p>Your answer: <?= e($c['options'][$c['chosen']] ?? '') ?></p><?php endif; ?>
      <p>Right answer: <strong><?= e($c['options'][$c['correct']] ?? '') ?></strong></p>
      <?php if ($c['explication'] !== ''): ?><p class="edu-muted"><?= e($c['explication']) ?></p><?php endif; ?>
    </article>
  <?php endforeach; ?>
</section>
<?php require __DIR__ . '/_bottom.php'; ?>
