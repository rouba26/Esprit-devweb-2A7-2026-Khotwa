<?php /* Attend : $stats, $moods, $reactionLabels */
ad_open('Moods and reactions', 'Totals of all members together. The mood or the note of one person is never shown to the team.');
$n = array_sum($stats['moodDist']); $sum = 0; foreach ($stats['moodDist'] as $m => $c) { $sum += $m * $c; } $byDay = array_column($stats['moodDaily'], 'avg_mood', 'day'); $days = [];
for ($i = 13; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i days")); $days[date('j M', strtotime($d))] = isset($byDay[$d]) ? round((float) $byDay[$d], 1) : 0; }
ad_nums([['Moods saved today', (int) $stats['moodToday']], ['Members', (int) $stats['moodMembers'], '', 'in the last 30 days'], ['Average mood', $n ? ad_num(round($sum / $n, 1)) . ' / 5' : 'none yet', '', 'in the last 30 days'], ['Hard days today', (int) $stats['lowToday']], ['Supportive reactions', (int) array_sum($stats['reactions'])], ['Mes Mots letters', (int) ($lettersCount ?? 0), '', 'count only (private)']]); ?>
<div class="two">
  <section class="box"><h2>Moods, last 30 days</h2><?php ad_bars(array_map(static fn($m, $c) => [$moods[$m], (int) $c], array_keys($stats['moodDist']), $stats['moodDist'])); ?></section>
  <section class="box"><h2>Average mood each day, last 14 days</h2><?php ad_cols($days, 'out of 5', 5); ?><p class="hint">From 1, very hard, to 5, great. No column means nobody saved a mood.</p></section>
  <section class="box"><h2>Reactions to messages</h2><?php ad_bars(array_map(static fn($k, $c) => [$reactionLabels[$k] ?? $k, (int) $c], array_keys($stats['reactions']), $stats['reactions'])); ?></section>
  <section class="box"><h2>Most supported messages</h2><?php if (!$stats['topPosts']): ?><p class="hint">No reaction yet.</p><?php else: ?><ul class="todo"><?php foreach ($stats['topPosts'] as $t): ?><li><b><?= (int) $t['n'] ?></b><p><?= e(mb_strimwidth((string) $t['contenu'], 0, 110, '…')) ?><small><?= e($t['group_name']) ?>, <?= $t['anonyme'] ? 'anonymous' : e($t['username']) ?></small></p><a class="do" href="<?= ad_url('support_group', ['id' => $t['group_id']]) ?>#post-<?= (int) $t['id'] ?>">Open<span class="sr"> the message</span></a></li><?php endforeach; ?></ul><?php endif; ?></section>
</div>
<?php ad_close(); ?>
