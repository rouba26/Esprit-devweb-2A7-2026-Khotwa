<?php /* attend : $e (EventModel), $rows (array) — pseudos seulement, aucune donnée personnelle */ ?>
<h2><?= e($e->getTitre()) ?></h2>
<p class="hint"><?= count($rows) ?> registered out of <?= (int) $e->getCapacite() ?> place(s) · <?= e(fmt_date($e->getDateEvent())) ?> · usernames only</p>
<?php if (!$rows): ?>
  <p class="hint">No one has registered yet.</p>
<?php else: ?>
  <ul class="plain"><?php foreach ($rows as $r): ?><li><?= e($r['username']) ?> <small>· registered on <?= e(substr($r['created_at'], 0, 10)) ?></small></li><?php endforeach; ?></ul>
<?php endif; ?>
