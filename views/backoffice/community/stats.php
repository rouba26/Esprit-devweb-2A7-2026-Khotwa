<?php /* Attend : $stats */
ad_open('Awareness & Community', 'Campaigns, events and how many people take part.');
ad_nums([['Campaigns', (int) $stats['campaigns'], ad_url('admin_campaigns'), (int) $stats['en_cours'] . ' ongoing'], ['Published events', (int) $stats['events'], ad_url('admin_events', ['statut' => 'publie']), (int) $stats['online'] . ' online'], ['Cancelled events', (int) $stats['annules'], ad_url('admin_events', ['statut' => 'annule'])], ['Registrations', (int) $stats['inscrits']], ['Places taken', (int) $stats['fill'] . '%'], ['Campaign supporters', (int) $stats['supports']]]); ?>
<div class="two">
  <section class="box"><h2>Events, last 6 months</h2><?php ad_cols(ad_months($stats['months']), 'events'); ?></section>
  <section class="box"><h2>Fullest events</h2><?php if (!$stats['top']): ?><p class="hint">No event yet.</p><?php else: ad_bars(array_map(static fn($t) => [$t['titre'], (int) $t['taux'], (int) $t['nb_inscrits'] . ' of ' . (int) $t['capacite']], $stats['top']), 100); endif; ?></section>
</div>
<section class="box"><h2>Support for each campaign</h2><?php if (!$stats['campaignSupports']): ?><p class="hint">No campaign yet.</p><?php else: ad_bars(array_map(static fn($c) => [$c['titre'], min(100, $c['n'] / max(1, (int) $c['support_goal']) * 100), (int) $c['n'] . ' of ' . (int) $c['support_goal']], $stats['campaignSupports']), 100); endif; ?></section>
<?php ad_close(); ?>
