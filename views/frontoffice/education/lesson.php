<?php
$pageTitle = $lesson['titre'];
$eduTab = 'academy';
require __DIR__ . '/_top.php';
$lid = (int) $lesson['id'];
$isPublished = $lesson['statut'] === 'publie';
$gameNames = ['chess' => 'Chess', 'memory' => 'Memory match', 'connect4' => 'Connect four'];
$isQuestions = $quiz && ($quiz['game_type'] ?? 'questions') === 'questions';
?>
<div class="lb-desk c-<?= e($lesson['categorie']) ?>">
  <aside class="lb-tools">
    <a class="or-link" href="index.php?action=academy">Back to the shelves</a>
    <div class="lb-marker" aria-hidden="true"><i data-readbar></i></div>
    <p><strong><?= (int) $minutes ?> min</strong><br><?= e(lesson_level_label($lesson['niveau'])) ?></p>
    <div data-reader hidden><button type="button" class="mn-btn-soft" data-listen aria-pressed="false">Listen</button><button type="button" class="mn-btn-soft" data-bigger aria-pressed="false">Bigger text</button><button type="button" class="mn-btn-soft" data-print>Print</button></div>
  </aside>
  <article class="lb-page edu-article">
    <?php if ($isPublished): ?><form method="post" action="index.php?action=lesson_save"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $lid ?>"><input type="hidden" name="back" value="lesson"><button type="submit" class="lb-ribbon" aria-pressed="<?= $isSaved ? 'true' : 'false' ?>" title="<?= $isSaved ? 'Take the ribbon off' : 'Mark with a ribbon' ?>"><span class="sr-only"><?= $isSaved ? 'Remove from saved lessons' : 'Save for later' ?></span></button></form><?php endif; ?>
    <p class="or-hand"><?= e(lesson_category_label($lesson['categorie'])) ?></p>
    <h1><?= e($lesson['titre']) ?></h1>
    <?php if (!empty($lesson['resume'])): ?><p class="mn-lead"><?= e($lesson['resume']) ?></p><?php endif; ?>
    <?php if (!empty($lesson['image'])): ?><img class="lb-plate" src="<?= e('img/uploads/' . basename($lesson['image'])) ?>" alt=""><?php endif; ?>
    <div class="edu-content" data-read><?php foreach (preg_split("/\R{2,}/", trim((string) $lesson['contenu'])) as $para): ?><p><?= nl2br(e($para)) ?></p><?php endforeach; ?></div>
    <?php if (!empty($lesson['video_url'])): ?><p><a class="mn-btn-soft" href="<?= e($lesson['video_url']) ?>" target="_blank" rel="noopener noreferrer">Watch the video (opens a new tab)</a></p><?php endif; ?>
    <?php if ($isPublished): ?>
      <form method="post" action="index.php?action=lesson_finish" class="lb-end"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $lid ?>"><input type="hidden" name="back" value="lesson">
        <?php if ($isFinished): ?><b class="lb-read">Read</b><span>It is stamped on your library card.</span><button type="submit" class="or-link">Mark as not read</button>
        <?php else: ?><span>Finished? Stamp it on your library card.</span><button type="submit" class="btn btn-primary">Stamp it as read</button><?php endif; ?></form>
    <?php endif; ?>
  </article>
</div>

<?php if ($quiz): ?>
  <section class="or-slip"><div><strong><?= e($quiz['titre']) ?></strong><span><?php if ($isQuestions): ?><?= (int) $quiz['score_max'] ?> questions, <?= (int) $quiz['score_passage'] ?> right answers to pass. Passing also stamps this book.<?php else: ?>A short game to take a break: <?= e($gameNames[$quiz['game_type']] ?? 'Game') ?>.<?php endif; ?><?php if ($best): ?> Your best score is <?= (int) $best['score'] ?> of <?= (int) $best['score_max'] ?>.<?php endif; ?></span></div>
    <a class="btn btn-primary" href="index.php?action=quiz_take&amp;id=<?= (int) $quiz['id'] ?>"><?= $isQuestions ? ($best ? 'Try the quiz again' : 'Take the quiz') : 'Play' ?></a></section>
<?php endif; ?>
<?php if (!empty($related)): ?>
  <section class="lb-next"><h2>On the same shelf</h2><div class="lb-shelf"><?php $done = false; unset($saved); foreach ($related as $l) { require __DIR__ . '/_book.php'; } ?></div></section>
<?php endif; ?>
<?php require __DIR__ . '/_bottom.php'; ?>
