<?php
// Recovery Intelligence. $data: this person's data, $r: answer of the Python service (or null), $goalThemes: themes of the goals.
$pageTitle = 'My journey analysis';
$soTab = 'intelligence';
$themeName = static fn(string $k): string => $goalThemes[$k] ?? $k;
$dimName = static fn(string $d): string => TalkController::THEMES[$d] ?? (SO_DIMENSIONS[$d] ?? $d);
$say = static function (array $o) use ($themeName): string {
    $a = (int) ($o['a'] ?? 0); $b = (int) ($o['b'] ?? 0); $t = $themeName((string) ($o['theme'] ?? ''));
    return match ($o['code']) {
        'too_recent'   => "Your journey is still new ($a days). Trends will appear after four weeks.",
        'regular_up'   => "You were active on $a days in the last two weeks, against $b before. You came back more often.",
        'regular_down' => "You were active on $a days in the last two weeks, against $b before. Some periods are harder, and that is normal.",
        'regular_same' => "Your rhythm is steady: $a active days in the last two weeks, against $b before.",
        'hard_days'    => "Hard days noted: $a in the last two weeks, $b before.",
        'mood_up'      => 'The moods you noted are a little brighter than two weeks before.',
        'mood_down'    => 'The moods you noted are a little heavier than two weeks before. Talking to someone can help.',
        'mood_same'    => 'The moods you noted are about the same as two weeks before.',
        'theme_done'   => "Goals you finish most often: “{$t}” ($a).",
        'theme_left'   => "Goals you let go most often: “{$t}” ($a). Another kind or a smaller step may suit you better.",
        default        => '',
    };
};
?>
<?php include __DIR__ . '/_page_top.php'; ?>
<link rel="stylesheet" href="<?= so_asset('css/so-talk.css') ?>">
<section class="tk">
  <h1>My journey analysis</h1>
  <p class="tk-small">These are observations from what you recorded. They are not a diagnosis and not a prediction, and a finished goal does not by itself mean better health.</p>
  <?php if ($r === null): ?>
    <p class="tk-bot">The analysis is not available right now. Your data is safe: please come back later.</p>
  <?php else: $j = $r['journey']; $e = $r['reevaluation']; ?>
    <h2>Your recent weeks</h2>
    <p>Days with something done, week by week. The last bar is this week.</p>
    <ol class="tk-weeks" dir="ltr"><?php foreach ($j['weeks'] as $n): ?><li><span style="height:<?= (int) round(min(7, (int) $n) / 7 * 100) ?>%"></span><b><?= (int) $n ?></b></li><?php endforeach; ?></ol>
    <ul><?php foreach ($j['observations'] as $o): ?><li><?= e($say($o)) ?></li><?php endforeach; ?></ul>

    <h2>Ideas for your next step</h2>
    <?php if (!$j['suggestions'] && !$r['offer']): ?><p>Keep going at your own pace.</p><?php endif; ?>
    <ul>
      <?php foreach ($j['suggestions'] as $s): ?><li><?= e($s['code'] === 'smaller' ? 'Several goals felt too big. Try a smaller one.' : 'Nothing has been noted for two weeks. One very small goal is enough to start again.') ?></li><?php endforeach; ?>
      <?php foreach ($r['offer'] as $t): ?><li><?= e('Your last assessment points to a subject with no goal yet: “' . $themeName($t) . '”.') ?></li><?php endforeach; ?>
    </ul>
    <p><a class="btn btn-primary" href="index.php?action=m3_index">Open my Recovery Journey</a></p>

    <h2>Between two assessments</h2>
    <?php if (!$e): ?><p>Take the same kind of assessment a second time to compare. Your first result stays saved.</p>
    <?php else: ?>
      <p><?= e(SO_MODES[$e['mode']] ?? $e['mode']) ?> · <?= so_date($e['previous_date']) ?> → <?= so_date($e['last_date']) ?></p>
      <p><strong>Overall score</strong> <?= so_pct($e['before']) ?> → <?= so_pct($e['after']) ?></p>
      <ul>
        <?php foreach (['down' => 'Less present in your answers', 'up' => 'More present in your answers', 'themes_new' => 'New themes you confirmed', 'themes_gone' => 'Themes you no longer mentioned', 'themes_kept' => 'Themes still present'] as $k => $label): if ($e[$k]): ?>
          <li><strong><?= e($label) ?></strong><ul><?php foreach ($e[$k] as $d): ?><li><?= e($dimName($d)) ?></li><?php endforeach; ?></ul></li>
        <?php endif; endforeach; ?>
        <li><?= e('Between the two, you were active on ' . (int) $e['active_days'] . ' days and finished ' . (int) $e['goals_done'] . ' goals.') ?></li>
      </ul>
      <p class="tk-small">Both happened in the same period. This does not show that one caused the other.</p>
      <?php if ($e['guided']): ?><p class="tk-small">Only one of the two started with your own words, so its questions may differ. Compare with care.</p><?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>
</section>
<?php include __DIR__ . '/_page_bottom.php'; ?>
