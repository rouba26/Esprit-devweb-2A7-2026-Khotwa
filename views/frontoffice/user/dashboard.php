<?php
$pageTitle = 'My space';
$currentPage = 'dashboard';
$homeLook = true;
$place = 'home';
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$dayWord = static function (string $d): string {
    $n = (int) round((strtotime($d) - strtotime('today')) / 86400);
    return $n === 0 ? 'today' : ($n === 1 ? 'tomorrow' : ($n < 7 ? 'on ' . date('l', strtotime($d)) : 'on ' . date('j F', strtotime($d))));
};
?>
<!DOCTYPE html>
<html lang="en">
<head><?php include_once FRONT_INC . 'head.php'; ?></head>
<body id="top" class="acct pl pl-home">
<?php include_once FRONT_INC . 'public_nav.php'; ?>
<main class="hm" id="main">
  <?php render_flashes(); ?>
  <?php if ($user->isPro()): include __DIR__ . '/pro_workspace.php'; else:
    $next = $workspace['next'][0] ?? null; $n = count($workspace['next']);
    // notes on the hall table: link, text, action
    $notes = [];
    if ($next) { $notes[] = ['my_appointments', 'Appointment ' . $dayWord($next['date_rdv']) . ' at ' . substr($next['heure'], 0, 5) . ($next['mode'] === 'en_ligne' ? ', online' : ''), 'See it']; }
    if ($today['event']) { $notes[] = ['event&amp;id=' . (int) $today['event']['id'], $today['event']['titre'] . ' ' . $dayWord($today['event']['date_event']) . ' at ' . substr($today['event']['heure'], 0, 5), 'See my ticket']; }
    if ($today['todo'] > 0) { $notes[] = ['m3_index', $today['todo'] === 1 ? 'One goal is not marked yet' : $today['todo'] . ' goals are not marked yet', 'Open my world']; }
    if (!$today['mood']) { $notes[] = ['support_space', 'How are you feeling today?', 'Choose my light']; }
    if ($today['letter']) { $notes[] = ['support_capsules', 'A letter from you opens ' . $dayWord($today['letter']['date_cible']), 'See my letters']; }
    if ($today['book']) { $notes[] = ['lesson&amp;id=' . (int) $today['book']['id'], 'You set a book aside: ' . $today['book']['titre'], 'Read it']; }
    $notes = array_slice($notes, 0, 4);
    $keys = [
        ['so_space', 'Smart Orientation', 'Take stock, choose a direction'],
        ['medical_network', 'Professionals', 'Find someone and book'],
        ['my_appointments', 'My appointments', $workspace['pending'] . ' waiting, ' . $n . ' coming up'],
        ['m3_index', 'My journey', $today['goals'] === 0 ? 'Start with one goal' : ($today['goals'] === 1 ? '1 goal in progress' : $today['goals'] . ' goals in progress')],
        ['support_space', 'Emotional support', 'A calm corner, circles, letters'],
        ['academy', 'Library', 'Short lessons and quizzes'],
        ['my_events', 'My tickets', $today['event'] ? 'Next one ' . $dayWord($today['event']['date_event']) : 'No event planned'],
    ];
  ?>
  <section class="hm-hello">
    <a class="hm-photo" href="index.php?action=profile"><img src="<?= e(avatar_url($user->getPhoto())) ?>" alt="My profile"></a>
    <div><h1><?= e($greeting) ?>, <?= e($user->getUsername()) ?></h1><p class="mn-lead"><?= $notes ? 'A few things are waiting on the table.' : 'Nothing is waiting for you today. Come in anyway.' ?></p></div>
  </section>
  <ul class="hm-table<?= $notes ? '' : ' is-bare' ?>" aria-label="Today">
    <?php foreach ($notes as $i => $note): ?><li class="n<?= $i ?>"><a href="index.php?action=<?= $note[0] ?>"><span><?= e($note[1]) ?></span><b><?= e($note[2]) ?></b></a></li><?php endforeach; ?>
    <?php include __DIR__ . '/_candle.php'; ?>
    <?php if (count($notes) < 3): $lights = $today['lights']; ?><li class="hm-jar"><a href="index.php?action=support_space#lights" title="My last 30 lights" aria-label="My last 30 lights"><?php include __DIR__ . '/_jar.php'; ?></a><a class="hm-tag" href="index.php?action=support_space<?= $today['mood'] ? '#lights' : '' ?>"><b><?= $today['mood'] ? "Today's light is in the jar" : 'Add your mood to fill the jar' ?></b></a></li><?php endif; ?>
  </ul>
  <h2 class="hm-title">Take a key</h2>
  <?php require __DIR__ . '/_keys.php'; endif; ?>
  <?php require __DIR__ . '/_logins.php'; ?>
</main>
<?php include_once FRONT_INC . 'public_footer.php'; include_once FRONT_INC . 'scripts.php'; ?>
<script src="js/home-template.js?v=58"></script>
<script src="<?= so_asset('js/khotwa-orientation.js') ?>"></script>
</body>
</html>
