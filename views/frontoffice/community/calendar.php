<?php
$pageTitle = 'Calendar';
$comTab = 'calendar';
require __DIR__ . '/_top.php';
$count = array_sum(array_map('count', $byDay));
?>
<section class="com-cal-wrap"><i class="st-rings" aria-hidden="true"></i>
  <header class="com-cal-head">
    <a class="com-cal-arrow" href="index.php?action=calendar&amp;month=<?= e($prev) ?>" aria-label="Previous month"><svg class="is-flip" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
    <div><h1><?= e($label) ?></h1><p class="st-sub"><?= $count ?> event<?= $count === 1 ? '' : 's' ?> this month</p></div>
    <a class="com-cal-arrow" href="index.php?action=calendar&amp;month=<?= e($next) ?>" aria-label="Next month"><svg class="is-flip" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
  </header>
  <table class="com-cal">
    <thead><tr><?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d): ?><th scope="col"><?= $d ?></th><?php endforeach; ?></tr></thead>
    <tbody><tr>
    <?php
    $cell = 0;
    for ($i = 0; $i < $offset; $i++) { echo '<td class="off"></td>'; $cell++; }
    for ($d = 1; $d <= $daysInMonth; $d++) {
        if ($cell > 0 && $cell % 7 === 0) { echo '</tr><tr>'; }
        $key = $month . '-' . sprintf('%02d', $d);
        $has = !empty($byDay[$key]);
        echo '<td class="' . ($key === date('Y-m-d') ? 'today ' : '') . ($has ? 'has' : '') . '"><span class="d">' . $d . '</span>';
        foreach ($byDay[$key] ?? [] as $ev) {
            echo '<a href="index.php?action=event&amp;id=' . (int) $ev['id'] . '"><b>' . e(substr($ev['heure'], 0, 5)) . '</b> ' . e($ev['titre']) . '</a>';
        }
        echo '</td>';
        $cell++;
    }
    while ($cell % 7 !== 0) { echo '<td class="off"></td>'; $cell++; }
    ?>
    </tr></tbody>
  </table>
  <?php if ($count): ?>
    <ol class="com-agenda" aria-label="Events this month">
      <?php foreach ($byDay as $day => $list): foreach ($list as $ev): ?>
        <li><a href="index.php?action=event&amp;id=<?= (int) $ev['id'] ?>"><time datetime="<?= e($day) ?>"><?= e(date('D j', strtotime($day))) ?></time><span><?= e($ev['titre']) ?></span><small><?= e(substr($ev['heure'], 0, 5)) ?></small></a></li>
      <?php endforeach; endforeach; ?>
    </ol>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/_bottom.php'; ?>
