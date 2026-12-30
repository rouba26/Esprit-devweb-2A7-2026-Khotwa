<?php
$pageTitle = 'The library';
$eduTab = 'academy';
require __DIR__ . '/_top.php';
$lengths = ['' => 'Any length', 'short' => 'Up to 3 min', 'medium' => '4 to 8 min', 'long' => 'Over 8 min'];
$pct = $summary['published'] ? (int) round($summary['finished'] / $summary['published'] * 100) : 0;
$filtered = $q !== '' || $category !== '' || $level !== '' || $length !== '';
// one shelf for each topic; a search puts every book it found on one shelf
$byTopic = $q === '' && $level === '' && $length === '';
$canWrite = in_array($_SESSION['role'] ?? '', ['professional', 'admin'], true);
$objects = ['alcool' => 'lamp', 'drogues' => 'shelf-hourglass', 'tabac' => 'shelf-plant', 'sante_mentale' => 'shelf-picture', 'proches' => 'shelf-tea'];
$keep = fn(array $over) => 'index.php?' . http_build_query(array_filter(array_merge(['action' => 'academy', 'q' => $q, 'categorie' => $category, 'niveau' => $level, 'duree' => $length], $over), fn($v) => $v !== ''));
?>
<div class="lb-hall">
  <header>
    <h1>Take a book off the shelf</h1>
    <p class="mn-lead">Short lessons written by professionals. Read at your own pace, then check what stays with you.</p>
    <a class="lb-card" href="index.php?action=academy_progress"><strong>My library card</strong>
      <span><b><?= (int) $summary['finished'] ?></b> of <?= (int) $summary['published'] ?> read</span><span><b><?= (int) $summary['passed'] ?></b> <?= (int) $summary['passed'] === 1 ? 'quiz' : 'quizzes' ?> passed</span><span><b><?= (int) $summary['streak'] ?></b> <?= (int) $summary['streak'] === 1 ? 'day' : 'days' ?> in a row</span></a>
  </header>
  <?php $mythBack = 'academy'; require __DIR__ . '/_myth.php'; ?>
</div>

<section class="lb-room" aria-label="Lessons">
  <form method="get" class="pl-search lb-search" role="search">
    <input type="hidden" name="action" value="academy"><?php if ($category !== ''): ?><input type="hidden" name="categorie" value="<?= e($category) ?>"><?php endif; ?>
    <label for="edu-q" class="sr-only">Search the lessons</label><input id="edu-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Alcohol, stress, talking to a friend">
    <label class="sr-only" for="edu-level">Level</label><select id="edu-level" name="niveau"><option value="">Any level</option><?php foreach (LESSON_LEVELS as $k => $v): ?><option value="<?= e($k) ?>" <?= $level === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
    <label class="sr-only" for="edu-length">Reading time</label><select id="edu-length" name="duree"><?php foreach ($lengths as $k => $v): ?><option value="<?= e($k) ?>" <?= $length === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
    <button class="btn btn-primary" type="submit">Search</button>
  </form>
  <nav class="pp-tabs lb-topics" aria-label="Topics"><a href="<?= e($keep(['categorie' => ''])) ?>"<?= $category === '' ? ' aria-current="page"' : '' ?>>All shelves</a><?php foreach (LESSON_CATEGORIES as $k => $v): ?><a href="<?= e($keep(['categorie' => $k])) ?>"<?= $category === $k ? ' aria-current="page"' : '' ?>><?= e($v) ?></a><?php endforeach; ?></nav>
  <?php if ($byTopic): foreach (LESSON_CATEGORIES as $topic => $name): if ($category !== '' && $category !== $topic) { continue; }
    $books = array_values(array_filter($lessons, static fn($l) => $l['categorie'] === $topic)); $n = count($books); ?>
    <section class="lb-topic<?= $n ? '' : ' is-empty' ?>" aria-label="<?= e($name) ?>"><div class="lb-shelf">
      <article class="lb-item lb-name"><div><h2><?= e($name) ?></h2><?php if ($n): ?><p><?= $n ?> <?= $n === 1 ? 'book' : 'books' ?></p><?php endif; ?></div></article>
      <?php foreach ($books as $l) { $done = in_array((int) $l['id'], $finishedIds, true); $saved = in_array((int) $l['id'], $savedIds, true); $hasQuiz = in_array((int) $l['id'], $quizLessons, true); require __DIR__ . '/_book.php'; } ?>
      <?php if (!$n): ?><article class="lb-item lb-empty"><a href="index.php?action=<?= $canWrite ? 'lesson_form' : 'medical_network' ?>"><span>No book here yet</span><b><?= $canWrite ? 'Write the first one' : 'Ask a professional' ?></b></a></article><?php endif; ?>
      <?php if ($n < 2): ?><img class="lb-object o-<?= e($topic) ?>" src="<?= so_asset('assets/places/' . $objects[$topic] . '.webp') ?>" alt=""><?php endif; ?>
    </div></section>
  <?php endforeach; elseif (!$lessons): ?>
    <div class="lb-none"><h2>This shelf is empty for now</h2><p>Try another word or another shelf.</p><a class="btn btn-primary" href="index.php?action=academy">Show every book</a></div>
  <?php else: ?>
    <?php if ($filtered): ?><p class="lb-count"><?= count($lessons) ?> <?= count($lessons) === 1 ? 'book' : 'books' ?> found. <a class="or-link" href="index.php?action=academy">Show every book</a></p><?php endif; ?>
    <div class="lb-shelf"><?php foreach ($lessons as $l) { $done = in_array((int) $l['id'], $finishedIds, true); $saved = in_array((int) $l['id'], $savedIds, true); $hasQuiz = in_array((int) $l['id'], $quizLessons, true); require __DIR__ . '/_book.php'; } ?><?php if (count($lessons) < 4): ?><img class="lb-lamp" src="assets/places/lamp.webp" alt=""><?php endif; ?></div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/_bottom.php'; ?>
