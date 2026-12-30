<?php
// M2 : professional workspace (requests, agenda, consultations), inside the home look
$psNext = $workspace['next'][0] ?? null;
$psToday = date('Y-m-d');
$psTomorrow = date('Y-m-d', strtotime('+1 day'));
$psDay = static function (string $d) use ($psToday, $psTomorrow): string {
    if ($d === $psToday) { return 'Today'; }
    if ($d === $psTomorrow) { return 'Tomorrow'; }
    return date('D j M', strtotime($d));
};
$psMode = static fn(array $r): string => $r['mode'] === 'en_ligne' ? 'Online' : 'In person';
$psPending = (int) $workspace['pending'];
$psTodayCount = (int) $workspace['today'];
$psSummary = $psTodayCount === 0 ? 'No consultations confirmed for today' : ($psTodayCount === 1 ? '1 consultation confirmed for today' : $psTodayCount . ' consultations confirmed for today');
$psSummary .= $psPending > 0 ? ', and ' . ($psPending === 1 ? '1 request is' : $psPending . ' requests are') . ' waiting for your answer.' : '. No requests are waiting.';
$keys = [
    ['professional_agenda', 'My agenda', 'Your week and your free slots'],
    ['professional_appointments', 'Requests', $psPending === 0 ? 'All answered' : ($psPending === 1 ? '1 waiting for you' : $psPending . ' waiting for you')],
    ['my_consultations', 'Consultations', (int) $workspace['completed'] . ' completed'],
    ['medical_tools', 'Practice location', 'Where patients find you'],
    ['profile', 'My profile', 'Specialty, city and photo'],
];
?>
<section class="hm-hello">
  <a class="hm-photo" href="index.php?action=profile"><img src="<?= e(avatar_url($user->getPhoto())) ?>" alt="My profile"></a>
  <div><h1><?= e($greeting) ?>, <?= e($user->getUsername()) ?></h1><p class="mn-lead"><?= e($psSummary) ?></p>
    <div class="or-acts"><a class="btn btn-primary" href="index.php?action=professional_agenda">Open my agenda</a><?php if ($psPending > 0): ?><a class="or-link" href="index.php?action=professional_appointments">Answer the requests</a><?php endif; ?></div></div>
</section>
<section class="hm-desk">
  <?php if ($psNext): $psT = strtotime($psNext['date_rdv']); ?>
    <span class="md-cal"><span><?= e(date('F', $psT)) ?></span><strong><?= e(date('j', $psT)) ?></strong><small><?= e(date('l', $psT)) ?>, <?= e(substr($psNext['heure'], 0, 5)) ?></small></span>
  <?php else: ?><span class="md-cal"><span><?= e(date('F')) ?></span><strong><?= e(date('j')) ?></strong><small><?= e(date('l')) ?></small></span><?php endif; ?>
  <div class="hm-sheet"><h2>Next consultations</h2>
    <?php if (!$workspace['next']): ?><p>Nothing confirmed yet. Add free slots in your agenda so people can book.</p>
    <?php else: ?><ol><?php foreach ($workspace['next'] as $rdv): ?><li><strong><?= e(substr($rdv['heure'], 0, 5)) ?></strong><span><?= e($psDay($rdv['date_rdv'])) ?></span><span><?= e($psMode($rdv)) ?></span></li><?php endforeach; ?></ol><?php endif; ?>
  </div>
</section>
<h2 class="hm-title">Take a key</h2>
<?php require __DIR__ . '/_keys.php'; ?>
