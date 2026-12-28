<?php
$pageTitle = 'Events';
$comTab = 'events';
$pageStyle = 'css/event-assistant.css';
$comScripts[] = so_asset('js/event-assistant.js');
require __DIR__ . '/_top.php';
$active = array_filter(['campaign' => $f['campaign'] ?: '', 'ville' => $f['ville'], 'format' => $f['format'], 'month' => $f['month'], 'q' => $f['q'], 'sort' => $f['sort']], fn($v) => $v !== '');
$formats = ['' => 'All', 'in_person' => 'In person', 'online' => 'Online'];
$link = fn(array $over) => 'index.php?' . http_build_query(array_filter(array_merge(['action' => 'events', 'campaign' => $f['campaign'] ?: '', 'ville' => $f['ville'], 'format' => $f['format'], 'month' => $f['month'], 'q' => $f['q'], 'sort' => $f['sort'], 'when' => $f['when'] === 'a_venir' ? '' : $f['when']], $over), fn($v) => $v !== ''));
?>
<header class="st-head"><h1>Come and meet people</h1><p class="mn-lead">Workshops, walks and online talks, led by professionals and volunteers. Take a ticket, it goes with your other tickets.</p><a class="or-link" href="index.php?action=calendar">See the month on a calendar</a></header>

<?php require __DIR__ . '/_event_assistant.php'; ?>
<h2 id="event-catalogue" class="ea-catalogue">Discover all events</h2>
<form class="com-filters pl-search" method="get" action="index.php">
  <input type="hidden" name="action" value="events">
  <div class="st-pick" role="group" aria-label="Format">
    <?php foreach ($formats as $k => $label): ?>
      <a href="<?= e($link(['format' => $k])) ?>"<?= $f['format'] === $k ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>
  <?php if ($f['format'] !== ''): ?><input type="hidden" name="format" value="<?= e($f['format']) ?>"><?php endif; ?>
  <label class="sr-only" for="f-month">Month</label>
  <select id="f-month" name="month"><option value="">Any month</option>
    <?php foreach ($months as $m): ?><option value="<?= e($m) ?>" <?= $f['month'] === $m ? 'selected' : '' ?>><?= e(MONTHS_FR[substr($m, 5, 2)] . ' ' . substr($m, 0, 4)) ?></option><?php endforeach; ?></select>
  <label class="sr-only" for="f-city">City</label>
  <select id="f-city" name="ville"><option value="">Any city</option>
    <?php foreach ($villes as $v): ?><option <?= $f['ville'] === $v ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
  <label class="sr-only" for="f-camp">Campaign</label>
  <select id="f-camp" name="campaign"><option value="">Any campaign</option>
    <?php foreach ($campaigns as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $f['campaign'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['titre']) ?></option><?php endforeach; ?></select>
  <label class="sr-only" for="f-when">When</label>
  <select id="f-when" name="when">
    <option value="a_venir" <?= $f['when'] === 'a_venir' ? 'selected' : '' ?>>Upcoming</option>
    <option value="passes" <?= $f['when'] === 'passes' ? 'selected' : '' ?>>Past</option>
    <option value="tous" <?= $f['when'] === 'tous' ? 'selected' : '' ?>>All dates</option></select>
  <label class="sr-only" for="f-q">Search events</label>
  <input id="f-q" name="q" maxlength="100" value="<?= e($f['q']) ?>" placeholder="Search events">
  <label class="sr-only" for="f-sort">Sort events</label>
  <select id="f-sort" name="sort">
    <option value="">Default order</option>
    <option value="soon" <?= $f['sort'] === 'soon' ? 'selected' : '' ?>>Earliest first</option>
    <option value="newest" <?= $f['sort'] === 'newest' ? 'selected' : '' ?>>Latest first</option>
    <option value="popular" <?= $f['sort'] === 'popular' ? 'selected' : '' ?>>Most registered</option>
  </select>
  <button class="btn btn-primary" type="submit">Show events</button>
</form>
<p class="com-count"><?= (int) $total ?> event<?= (int) $total === 1 ? '' : 's' ?><?= $active || $f['when'] !== 'a_venir' ? '. <a class="or-link" href="index.php?action=events">Clear the filters</a>' : '' ?></p>

<?php if (!$events): ?>
  <div class="st-none"><h2>No event matches</h2><p>Try another month or city, or look at the online events.</p><a class="btn btn-primary" href="index.php?action=events&amp;format=online">See online events</a></div>
<?php else: ?>
  <div class="st-tickets"><?php foreach ($events as $e): require __DIR__ . '/_event_card.php'; endforeach; ?></div>
<?php endif; ?>

<?php if ($pages > 1): ?>
  <nav class="com-pager" aria-label="Pages">
    <?php if ($f['page'] > 1): ?><a href="<?= qs(['page' => $f['page'] - 1]) ?>">Previous</a><?php endif; ?>
    <span>Page <?= (int) $f['page'] ?> of <?= (int) $pages ?></span>
    <?php if ($f['page'] < $pages): ?><a href="<?= qs(['page' => $f['page'] + 1]) ?>">Next</a><?php endif; ?>
  </nav>
<?php endif; ?>
<?php require __DIR__ . '/_bottom.php'; ?>
