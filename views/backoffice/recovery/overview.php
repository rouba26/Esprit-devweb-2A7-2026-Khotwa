<?php /* Attend : $s (IdeaModel::overview), $k, $themes, $focuses */
ad_open('Recovery Journey', 'My world: members choose small goals and their island grows. Notes and feelings are private and never shown here.');
ad_nums([['Worlds created', $s['worlds']], ['Active this month', $s['active'], '', 'members in the last 30 days'], ['Goals in progress', $s['current']], ['Goals reached', $s['done']], ['Let go without penalty', $s['letGo']], ['Written by members', $s['steps'] ? round($s['written'] / $s['steps'] * 100) . '%' : '0%', '', 'the others were suggested']]);
$name = static fn(array $list, $c): string => is_array($list[$c] ?? null) ? (string) ($list[$c][0] ?? $list[$c]['name'] ?? $c) : (string) ($list[$c] ?? $c);
$bars = static function (array $data, array $list) use ($name): array { $o = []; foreach ($data as $c => $n) { $o[] = [$name($list, $c), $n]; } return $o; }; ?>
<div class="two">
  <section class="box"><h2>Goals reached, last 6 months</h2><?php ad_cols(ad_months($s['months']), 'steps reached'); ?></section>
  <div style="display:grid;gap:1.3rem">
    <section class="box"><h2>What the goals were about</h2><?php if (!$s['themes']): ?><p class="hint">No goal reached yet.</p><?php else: ad_bars($bars($s['themes'], $themes)); endif; ?></section>
    <section class="box"><h2>What members work on</h2><?php if (!$s['focus']): ?><p class="hint">No world yet.</p><?php else: ad_bars($bars($s['focus'], $focuses)); endif; ?></section>
  </div>
</div>
<p class="hint">A line is hidden while it concerns fewer than <?= $k ?> members, so nobody can be recognised.</p>
<?php ad_close(); ?>
