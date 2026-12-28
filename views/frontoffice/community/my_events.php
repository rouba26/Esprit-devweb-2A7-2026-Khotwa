<?php
$pageTitle = 'My events';
$comTab = 'mine';
require __DIR__ . '/_top.php';
$registeredIds = array_map(fn($e) => $e->getId(), array_merge($upcoming, $past));
?>
<header class="st-head"><h1>My tickets</h1><p class="mn-lead">Everything you said yes to, pinned in one place.</p><a class="or-link" href="index.php?action=events">Find more events</a></header>

<div class="st-cork">
<?php if (!$upcoming): ?>
  <div class="st-none"><h2>The board is empty</h2><p>Pick a workshop or an online talk, it only takes a tap.</p><a class="btn btn-primary" href="index.php?action=events">Browse events</a></div>
<?php endif; ?>
<div class="st-tickets">
  <?php foreach ($upcoming as $e): ?>
    <div class="st-pinned">
      <?php require __DIR__ . '/_event_card.php'; ?>
      <div class="st-acts">
        <?php if ($e->getStatut() === 'annule'): ?>
          <p class="com-cancelled">Cancelled by the organiser.</p>
        <?php else: ?>
          <a class="or-link" href="index.php?action=event_ics&amp;id=<?= $e->getId() ?>">Add to my calendar</a>
          <form method="post" action="index.php?action=event_unregister" data-confirm="Cancel your registration?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $e->getId() ?>"><input type="hidden" name="from" value="list">
            <button class="or-link" type="submit">Give it back</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

</div>
<?php if ($past): ?>
  <h2 class="com-h2">Past</h2>
  <div class="st-tickets is-past"><?php foreach ($past as $e): require __DIR__ . '/_event_card.php'; endforeach; ?></div>
<?php endif; ?>
<?php require __DIR__ . '/_bottom.php'; ?>
