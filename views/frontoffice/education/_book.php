<?php /* One book standing on a shelf. Expects $l (lesson row); optional $done, $saved, $hasQuiz, $bookBack, $dated */
$lid = (int) $l['id']; ?>
<article class="lb-item">
  <div class="lb-book c-<?= e($l['categorie']) ?>">
    <a href="index.php?action=lesson&amp;id=<?= $lid ?>">
      <span class="lb-cover"><?php if (!empty($l['image'])): ?><img src="<?= e('img/uploads/' . basename($l['image'])) ?>" alt=""><?php endif; ?><strong><?= e($l['titre']) ?></strong><small><?= e(lesson_category_label($l['categorie'])) ?></small></span>
      <?php if (!empty($done)): ?><b class="lb-read">Read</b><?php endif; ?>
    </a>
    <?php if (isset($saved)): ?>
    <form method="post" action="index.php?action=lesson_save"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $lid ?>"><input type="hidden" name="back" value="<?= e($bookBack ?? 'academy') ?>">
      <button type="submit" class="lb-ribbon" aria-pressed="<?= $saved ? 'true' : 'false' ?>" title="<?= $saved ? 'Take the ribbon off' : 'Mark with a ribbon' ?>"><span class="sr-only"><?= $saved ? 'Remove from saved lessons' : 'Save for later' ?>: <?= e($l['titre']) ?></span></button></form>
    <?php endif; ?>
  </div>
  <div class="lb-label"><b><?= (int) ($l['minutes'] ?? LearningModel::readingMinutes((string) $l['contenu'])) ?> min, <?= e(mb_strtolower(lesson_level_label($l['niveau']))) ?><?= !empty($hasQuiz) ? ', with a quiz' : '' ?></b><?php if (!empty($l['resume'])): ?><p><?= e(mb_strimwidth($l['resume'], 0, 130, '…')) ?></p><?php endif; ?><?php if (!empty($l['auteur'])): ?><small>By <?= e($l['auteur']) ?></small><?php endif; ?></div>
</article>
