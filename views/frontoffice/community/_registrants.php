<?php /* attend : $e (EventModel), $rows (array) — pseudos seulement, aucune donnée personnelle */ ?>
<h2><?= e($e->getTitre()) ?></h2>
<p class="hint"><?= count($rows) ?> inscrit(s) sur <?= (int) $e->getCapacite() ?> place(s) · <?= e(fmt_date($e->getDateEvent())) ?> · pseudos seulement</p>
<?php if (!$rows): ?>
  <p class="hint">Aucun inscrit pour le moment.</p>
<?php else: ?>
  <ul class="plain"><?php foreach ($rows as $r): ?><li><?= e($r['username']) ?> <small>· inscrit(e) le <?= e(substr($r['created_at'], 0, 10)) ?></small></li><?php endforeach; ?></ul>
<?php endif; ?>
