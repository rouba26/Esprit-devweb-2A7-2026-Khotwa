<?php /* Attend : $stats */
ad_open('Emotional & Social Support', 'How the circles are used. Private letters and My future self are not counted.');
ad_nums([['Open circles', (int) $stats['groupesActifs'], ad_url('admin_support_groups', ['statut' => 'actif'])], ['Messages', (int) $stats['posts']], ['Posted anonymously', (int) $stats['partAnonymes'] . '%'], ['Reported', (int) $stats['signales'], ad_url('admin_support_moderation', ['statut' => 'signale'])], ['Hidden', (int) $stats['masques'], ad_url('admin_support_moderation', ['statut' => 'masque'])]]);
$weeks = []; foreach ($stats['weeks'] as $yw => $c) { $weeks['W' . (int) substr((string) $yw, 4)] = (int) $c; } ?>
<div class="two">
  <section class="box"><h2>Messages in each circle</h2><?php if (!$stats['byGroup']): ?><p class="hint">No circle yet.</p><?php else: ad_bars(array_map(static fn($g) => [$g['nom'], (int) $g['c']], $stats['byGroup'])); endif; ?></section>
  <section class="box"><h2>Reports, last 8 weeks</h2><?php ad_cols($weeks, 'reports'); ?><p class="hint">Counted in the week the message was written.</p></section>
</div>
<?php ad_close(); ?>
