<?php /* Attend : $rows (details, created_at), $spread [5..1 => n], $count, $average */
ad_open('Site ratings', 'Members rate the site at the bottom of a page. Names are not shown here.');
$words = [5 => '5 steps, the best', 4 => '4', 3 => '3', 2 => '2', 1 => '1 step']; [$list, $page, $pages] = ad_slice($rows); ?>
<?php if (!$count): ?><section class="box"><?php ad_empty('No rating yet', 'The first one will appear here.'); ?></section><?php else: ?>
<div class="two">
  <section class="box"><h2>Average</h2><p class="rate"><b><?= ad_num($average) ?></b> out of 5, from <?= $count ?> <?= $count === 1 ? 'rating' : 'ratings' ?></p>
    <?php ad_bars(array_map(static fn($n) => [$words[$n], $spread[$n]], array_keys($spread))); ?></section>
  <section class="box"><h2>Latest</h2><div class="tw"><table><thead><tr><th>Rating</th><th>Date</th></tr></thead><tbody>
    <?php foreach ($list as $r): ?><tr><td><strong><?= (int) $r['details'] ?> out of 5</strong></td><td class="nw"><?= ad_day($r['created_at'], true) ?></td></tr><?php endforeach; ?></tbody></table></div><?php ad_pager($page, $pages); ?></section>
</div><?php endif; ?>
<?php ad_close(); ?>
