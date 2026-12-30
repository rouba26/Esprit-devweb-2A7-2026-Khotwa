<?php
// Test account whose My world is complete. Local use, command line only:
//   php tools/seed_finished_world.php          creates the account once and plays every goal
//   php tools/seed_finished_world.php layout   puts its objects back in their places
// It goes through the same models as a real person, one day at a time, then moves its own dates back.
// Sign in: finished.world@khotwa.tn, with the same password as the seeded account sami_92.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
date_default_timezone_set('Africa/Tunis');
require_once __DIR__ . '/../models/WorldModel.php';
const NAME = 'finished_world', MAIL = 'finished.world@khotwa.tn';

$db = Database::getConnexion(); $worlds = new WorldModel($db); $steps = new StepModel($db); $c = WorldModel::catalogue();
$run = static function (string $sql, array $p = []) use ($db): PDOStatement { $s = $db->prepare($sql); $s->execute($p); return $s; };
$uid = (int) $run('SELECT id FROM users WHERE username = ? AND email = ?', [NAME, MAIL])->fetchColumn();

$layout = static function (int $uid) use ($run, $worlds): void {
    $file = __DIR__ . '/seed_finished_world.json'; if (!is_file($file)) { return; }
    $at = json_decode((string) file_get_contents($file), true);
    foreach ($run('SELECT id, item_key FROM journey_things WHERE user_id = ?', [$uid])->fetchAll(PDO::FETCH_ASSOC) as $t) {
        if (isset($at[$t['item_key']])) { [$x, $z, $r] = $at[$t['item_key']]; $worlds->place($uid, (int) $t['id'], true, (float) $x, (float) $z, (float) $r); }
    }
};
if (($argv[1] ?? '') === 'layout') { if (!$uid) { exit("No account yet.\n"); } $layout($uid); exit("Objects placed.\n"); }
if ($uid) { exit("The account already exists (id $uid). Nothing changed.\n"); }

$hash = $run("SELECT password FROM users WHERE username = 'sami_92'")->fetchColumn(); if (!$hash) { exit("The seeded account sami_92 is missing.\n"); }
$run("INSERT INTO users (username, email, password, role, actif, valide) VALUES (?,?,?,'user',1,1)", [NAME, MAIL, $hash]); $uid = (int) $db->lastInsertId();
[$d] = $worlds->check(['land' => 'meadow', 'home' => 'dar', 'roof' => 'teal', 'door' => 'blue', 'companion' => 'fennec', 'companion_name' => 'Biscuit', 'name' => 'Finished world (test)', 'focus' => 'none']);
$worlds->create($uid, $d);

/** One day passes: everything this account has moves back one day. */
$sleep = static function () use ($run, $uid): void {
    $run('UPDATE journey_worlds SET created_at = created_at - INTERVAL 1 DAY WHERE user_id = ?', [$uid]);
    $run('UPDATE journey_steps SET created_at = created_at - INTERVAL 1 DAY, done_at = done_at - INTERVAL 1 DAY WHERE user_id = ?', [$uid]);
    $run('UPDATE journey_stones SET laid_at = laid_at - INTERVAL 1 DAY WHERE user_id = ?', [$uid]);
    $run('UPDATE journey_things SET got_at = got_at - INTERVAL 1 DAY WHERE user_id = ?', [$uid]);
    $run('UPDATE journey_gifts SET given_at = given_at - INTERVAL 1 DAY, chosen_at = chosen_at - INTERVAL 1 DAY WHERE user_id = ?', [$uid]);
    $run("UPDATE journey_marks m LEFT JOIN journey_steps s ON s.id = m.step_id SET m.slot = CONCAT('tmp', m.id), m.created_at = m.created_at - INTERVAL 1 DAY, m.day = m.day - INTERVAL 1 DAY WHERE m.user_id = ?", [$uid]);
    $run("UPDATE journey_marks m LEFT JOIN journey_steps s ON s.id = m.step_id SET m.slot = IF(m.kind = 'hard', CONCAT('h:', m.day), CONCAT('s', m.step_id, ':', IF(s.rhythm = 'weekly', DATE_FORMAT(m.day, '%x-W%v'), m.day))) WHERE m.user_id = ?", [$uid]);
};

$ideas = StepModel::ideas(); $queue = array_keys($ideas); mt_srand(7); shuffle($queue);
usort($queue, static fn($a, $b) => ['small' => 0, 'medium' => 1, 'big' => 1][$ideas[$a][4]] <=> ['small' => 0, 'medium' => 1, 'big' => 1][$ideas[$b][4]]);
$again = array_values(array_filter(array_keys($ideas), static fn($k) => $ideas[$k][3] === '')); $total = count($c['companions']) + count($c['things']) + count($c['finds']);
$words = ['Sample note: slower than I thought, and fine.', 'Sample note: easier with someone.', 'Sample note: I want to keep this one.', '', '']; $day = 0; $done = 0; $r = 0;
$have = static fn(): int => (int) $run('SELECT COUNT(*) FROM journey_things WHERE user_id = ?', [$uid])->fetchColumn();
while ($day < 400) {
    $full = $have() >= $total;
    while ($steps->activeCount($uid) < StepModel::MAX_ACTIVE && ($queue || !$full)) {
        $k = $queue ? array_shift($queue) : $again[$r++ % count($again)];
        $worlds->dress($uid, ['focus' => $ideas[$k][3] ?: 'none']); $e = $steps->adopt($uid, $k, $worlds->find($uid)); if ($e && $r > 500) { exit("$k: $e\n"); }
    }
    $now = $steps->current($uid); if (!$now) { break; }
    foreach ($now as $s) { if ($s['rhythm'] === 'once' || $s['now'] || $s['ready']) { continue; }
        if ($s['rhythm'] === 'weekly' && $run('SELECT MAX(day) > CURDATE() - INTERVAL 7 DAY FROM journey_marks WHERE step_id = ?', [$s['id']])->fetchColumn()) { continue; }
        $steps->mark($uid, $s['id']);
     }
    foreach ($steps->current($uid) as $s) {
        if (!$s['ready']) { continue; }
        $out = $steps->finish($uid, $s['id'], ['words' => $words[$done % 5], 'feeling' => 3 + $done % 3], $worlds); if (isset($out['error'])) { exit($out['error'] . "\n"); } $done++; break;
    }
    if ($day % 17 === 9) { $steps->hard($uid, ''); }
    while ($g = $worlds->state($uid)['gift']) { $worlds->chooseGift($uid, $g['id'], $g['options'][mt_rand(0, count($g['options']) - 1)]['key']); }
    $worlds->pickUp($uid); $sleep(); $day++;
}
$worlds->dress($uid, ['focus' => 'none', 'season' => 'spring', 'sky' => 'day']); $layout($uid);
$run('UPDATE users SET created_at = (SELECT created_at FROM journey_worlds WHERE user_id = ?) WHERE id = ?', [$uid, $uid]);
$s = $worlds->state($uid);
printf("Account %d: %d days, %d goals finished, islands %s, %d of %d objects and friends, %d visitors, %d flowers.\n", $uid, $day, $done, implode(' ', $s['open']), $have(), $total, count($s['visitors']), count($s['marks']));
