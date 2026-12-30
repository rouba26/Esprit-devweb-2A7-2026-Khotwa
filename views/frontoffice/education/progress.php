<?php
$pageTitle = 'My library card';
$eduTab = 'progress';
require __DIR__ . '/_top.php';
$pct = $summary['published'] ? (int) round($summary['finished'] / $summary['published'] * 100) : 0;
$earned = count(array_filter($badges, fn($b) => $b['earned']));
$badgeIcon = [
    'first_lesson' => '<path d="M5 19V6.5A1.5 1.5 0 0 1 6.5 5H19v12H6.5A1.5 1.5 0 0 0 5 18.5z"/><path d="M9 9h6"/>',
    'three_lessons' => '<path d="M4 18V6l4-1v12zM10 18V5h4v13zM16 18l2-12 3 .5-2 12z"/>',
    'five_lessons' => '<path d="M4 10l8-5 8 5-8 5z"/><path d="M7 12v4c0 1.5 2.5 3 5 3s5-1.5 5-3v-4"/>',
    'first_pass' => '<circle cx="12" cy="12" r="8"/><path d="M8.5 12.5l2.5 2.5 4.5-5"/>',
    'five_passes' => '<path d="M8 4h8v5a4 4 0 0 1-8 0z"/><path d="M8 6H5v1a3 3 0 0 0 3 3M16 6h3v1a3 3 0 0 1-3 3M12 13v4M9 20h6"/>',
    'perfect' => '<path d="M12 3.5l2.5 5 5.5.8-4 3.9.9 5.5-4.9-2.6-4.9 2.6.9-5.5-4-3.9 5.5-.8z"/>',
    'myth_buster' => '<circle cx="11" cy="11" r="6"/><path d="M20 20l-4.5-4.5M9 11h4"/>',
    'streak_7' => '<path d="M12 21c4 0 6.5-2.7 6.5-6.2 0-3.5-2.6-5.4-3.8-8.3-1.4 2.2-2.6 3-3.8 3.4.2-2-.5-4.2-2-5.9C8.4 7.7 5.5 10.3 5.5 14.8 5.5 18.3 8 21 12 21z"/>',
    'collector' => '<path d="M7 4h10v16l-5-3.5L7 20z"/>',
];
?>
<div class="lb-mine">
  <section class="lb-stamps" aria-labelledby="card-title">
    <h1 id="card-title">My library card</h1>
    <p>Holder: <span class="or-hand"><?= e((string) ($_SESSION['username'] ?? '')) ?></span></p>
    <table><thead><tr><th scope="col">Title</th><th scope="col">Finished on</th></tr></thead><tbody>
      <?php foreach ($finished as $l): ?><tr><td><a href="index.php?action=lesson&amp;id=<?= (int) $l['id'] ?>"><?= e($l['titre']) ?></a></td><td><b><?= e(date('j M Y', strtotime($l['at']))) ?></b></td></tr><?php endforeach; ?>
      <?php for ($i = count($finished); $i < 4; $i++): ?><tr aria-hidden="true"><td>&nbsp;</td><td></td></tr><?php endfor; ?>
    </tbody></table>
    <p class="pl-small">Only you can see this card. <?= (int) $summary['finished'] ?> of <?= (int) $summary['published'] ?> books read, <?= $pct ?>%.</p>
  </section>
  <section class="lb-count-of"><h2>So far</h2><dl>
    <div><dt>Quizzes passed</dt><dd><?= (int) $summary['passed'] ?></dd></div>
    <div><dt>Myth cards right</dt><dd><?= (int) $summary['mythCorrect'] ?> of <?= (int) $summary['mythAnswered'] ?></dd></div>
    <div><dt>Days in a row</dt><dd><?= (int) $summary['streak'] ?></dd></div></dl>
    <a class="btn btn-primary" href="index.php?action=academy">Take another book</a></section>
</div>

<section class="lb-case" aria-labelledby="badges-title"><h2 id="badges-title">My badges</h2><p><?= $earned ?> of <?= count($badges) ?> earned</p>
  <ul><?php $tones = ['a', 'b', 'c', 'd', 'e']; $k = 0; foreach ($badges as $key => $b): $t = $tones[$k++ % 5]; ?>
    <li<?= $b['earned'] ? '' : ' class="is-off"' ?>><span class="lb-badge" aria-hidden="true"><img src="assets/places/badge-<?= $b['earned'] ? $t : 'off' ?>.webp" alt=""><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><?= $badgeIcon[$key] ?></svg></span>
      <strong><?= e($b['title']) ?></strong><small><?= e($b['how']) ?></small><em><?= $b['earned'] ? 'Earned' : (int) $b['have'] . ' of ' . (int) $b['need'] ?></em></li>
  <?php endforeach; ?></ul></section>

<section class="lb-next"><h2>Marked with a ribbon</h2>
  <?php if (!$saved): ?><p>Pull the ribbon on a book to find it here.</p><?php else: ?><div class="lb-shelf"><?php $mine = $saved; $saved = true; $bookBack = 'progress'; foreach ($mine as $l) { $done = false; require __DIR__ . '/_book.php'; } ?></div><?php endif; ?></section>

<div class="lb-two">
  <section class="edu-block" aria-labelledby="attempts-title">
    <div class="edu-block-head"><h2 id="attempts-title">Quiz history</h2><p><?= (int) $summary['attempts'] ?> attempt<?= (int) $summary['attempts'] === 1 ? '' : 's' ?></p></div>
    <?php if (!$attempts): ?><p class="pl-small">Your quiz scores will appear here.</p><?php endif; ?>
    <ul class="edu-rows">
      <?php foreach ($attempts as $a): ?>
        <li>
          <a href="index.php?action=lesson&amp;id=<?= (int) $a['lesson_id'] ?>"><strong><?= e($a['quiz_title']) ?></strong><small><?= e(date('j M Y, H:i', strtotime($a['created_at']))) ?></small></a>
          <span class="edu-score<?= (int) $a['passed'] ? ' is-pass' : '' ?>"><?= (int) $a['score'] ?>/<?= (int) $a['score_max'] ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php $mythBack = 'progress'; require __DIR__ . '/_myth.php'; ?>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
