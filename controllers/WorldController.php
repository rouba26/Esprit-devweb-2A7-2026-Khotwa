<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/WorldModel.php';
require_once __DIR__ . '/../models/StepModel.php';
require_once __DIR__ . '/../models/GoalModel.php';

/** Recovery Journey, "My world". The page script asks for JSON; without JavaScript the same forms go back to the page. */
class WorldController
{
    private WorldModel $world;
    private StepModel $steps;
    private GoalModel $goals;
    public function __construct() { $db = Database::getConnexion(); $this->world = new WorldModel($db); $this->steps = new StepModel($db); $this->goals = new GoalModel($db); }
    private function uid(): int { return (int) $_SESSION['user_id']; }
    private function render(string $view, array $data): void { extract($data, EXTR_SKIP); require __DIR__ . '/../views/frontoffice/recovery/' . $view . '.php'; }
    private static function local(): bool { return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true); }

    public function home(): void
    {
        UserController::requireAuth();
        $w = $this->world->find($this->uid());
        if (!$w) { $this->render('world_new', ['pageTitle' => 'Create my world', 'c' => WorldModel::catalogue()]); return; }
        $state = $this->world->state($this->uid()); $preview = $this->preview($state);
        $smart = null; $sm = new SmartModel();
        if ($preview === null && $sm->ready()) {
            $days = (int) ($_GET['compare'] ?? 30); if (!in_array($days, [7, 30, 90], true)) { $days = 30; }
            $smart = ['goals' => $sm->goals($this->uid()), 'letGo' => $sm->letGoList($this->uid()), 'days' => $days, 'compare' => $sm->compare($this->uid(), $days)];
        }
        $userGoals = [];
        $userProgress = [];
        $activeGoal = null;
        if ($preview === null) {
            $this->goals->syncUserSteps($this->uid(), (string) ($w['focus'] ?? 'none'));
            $userGoals = $this->goals->listUserGoalsWithProgress($this->uid());
            $userProgress = $this->goals->listUserProgressFeed($this->uid(), 20);
            $goalParam = (int) ($_GET['goal'] ?? 0);
            if ($goalParam > 0) {
                foreach ($userGoals as $ug) {
                    if ((int) $ug['id'] === $goalParam) {
                        $activeGoal = $ug;
                        break;
                    }
                }
                if ($activeGoal !== null) {
                    $state = $this->goalIslandState($state, $activeGoal);
                    $userProgress = array_values(array_filter($userProgress, static fn($p) => (int) $p['goal_id'] === $goalParam));
                }
            }
        }
        $pageTitle = $activeGoal !== null ? (string) $activeGoal['titre'] : $w['name'];
        $this->render('world', ['smart' => $smart, 'userGoals' => $userGoals, 'userProgress' => $userProgress, 'activeGoal' => $activeGoal, 'pageTitle' => $pageTitle, 'c' => WorldModel::catalogue(), 'state' => $preview ?? $state, 'preview' => $preview !== null, 'ideas' => $this->steps->suggest($this->uid(), $w), 'log' => $this->steps->log($this->uid()), 'fresh' => (bool) ($_SESSION['jw_fresh'] ?? false), 'appointments' => $this->appointments($state)]);
        unset($_SESSION['jw_fresh']);
    }

    public function create(): void
    {
        UserController::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !UserController::checkCsrf()) { flash('error', 'The page was open for too long. Please try again.'); redirect('m3_index'); }
        if (!$this->world->find($this->uid())) {
            [$d, $err] = $this->world->check($_POST);
            if ($err) { flash('error', implode(' ', $err)); redirect('m3_index'); }
            $this->world->create($this->uid(), $d); $_SESSION['jw_fresh'] = 1;
        }
        redirect('m3_index');
    }

    /** Every change in the world goes through here. */
    public function act(): void
    {
        UserController::requireAuth(); $uid = $this->uid();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !UserController::checkCsrf()) { $this->answer(['error' => 'The page was open for too long. Please reload it.'], 403); }
        $w = $this->world->find($uid); if (!$w) { $this->answer(['error' => 'Create your world first.'], 409); }
        $id = max(0, (int) (is_scalar($_POST['id'] ?? null) ? $_POST['id'] : 0)); $str = static fn(string $k) => is_string($_POST[$k] ?? null) ? $_POST[$k] : ''; $r = []; $bad = 'This could not be changed. Please reload the page.';
        switch ($str('do')) {
            case 'suggest': $th = $str('theme'); $this->answer(['ideas' => $this->steps->suggest($uid, $w, isset(WorldModel::catalogue()['themes'][$th]) ? $th : '', $th === '' ? 6 : 12)]);
            case 'adopt': $e = $this->steps->adopt($uid, $str('idea'), $w); $r = $e ? ['error' => $e] : ['msg' => 'Planted. It will open a little each time you take care of it.']; break;
            case 'write': [$e, $safe] = $this->steps->write($uid, $_POST, $w); $r = $safe ? ['safety' => true, 'error' => 'Stopping alcohol, medicine or some substances suddenly can be dangerous. Please plan it with a doctor. To keep this goal, tick the box to say that a professional is, or will be, involved.'] : ($e ? ['error' => $e] : ['msg' => 'Planted, in your own words.']); break;
            case 'mark': $e = $this->steps->mark($uid, $id); $r = $e ? ['error' => $e] : ['events' => [['t' => 'mark', 'id' => $id]], 'msg' => 'Counted. A flower opened.']; break;
            case 'unmark': $r = $this->steps->unmark($uid, $id) ? ['msg' => 'Taken back.'] : ['error' => $bad]; break;
            case 'finish': $r = $this->steps->finish($uid, $id, $_POST, $this->world); if (empty($r['error'])) { $r['msg'] = 'Finished. It is kept on your shelf.'; $r['step'] = $id; } break;
            case 'extend': $sm = new SmartModel(); $r = $sm->ready() && $sm->extend($uid, $id, (int) $str('days')) ? ['msg' => 'The date is updated.'] : ['error' => $bad]; break;
            case 'revive': $sm = new SmartModel(); $e = $sm->ready() ? $sm->revive($uid, $id, StepModel::MAX_ACTIVE) : $bad; $r = $e ? ['error' => $e] : ['msg' => 'Welcome back to it.']; break;
            case 'rest': case 'resume': case 'letgo':
                $to = ['rest' => 'resting', 'resume' => 'active', 'letgo' => 'let_go'][$str('do')];
                $r = $this->steps->setStatus($uid, $id, $to) ? ['msg' => ['resting' => 'It can rest as long as you need.', 'active' => 'Welcome back to it.', 'let_go' => 'Let go. The flowers it gave stay.'][$to]] : ['error' => $bad];
                if ($to === 'let_go' && empty($r['error'])) { $sm = new SmartModel(); if ($sm->ready()) { $sm->noteLetGo($uid, $id, $str('reason')); } } break;
            case 'hard': $new = $this->steps->hard($uid, trim($str('note'))); $r = ['hard' => true, 'events' => $new ? [['t' => 'hard']] : [], 'msg' => $new ? 'A blue flower opened. It gives light at night.' : 'Your words for today are saved.']; break;
            case 'dress': $r = $this->world->dress($uid, $_POST) ? ['msg' => 'Changed.'] : ['error' => $bad]; break;
            case 'place': $r = $this->world->place($uid, $id, $str('placed') === '1', (float) $str('x'), (float) $str('z'), (float) $str('rot')) ? ['msg' => 'Saved.'] : ['error' => $bad]; break;
            case 'path': $r = $this->world->path($uid, $str('place')) ? ['msg' => 'Your next stones will go there.'] : ['error' => $bad]; break;
            case 'gift': $g = $this->world->chooseGift($uid, $id, $str('key')); $r = $g ? ['events' => [$g], 'msg' => 'It is yours.'] : ['error' => $bad]; break;
            case 'pickup': $f = $this->world->pickUp($uid); $r = $f ? ['events' => [$f]] : ['error' => 'Nothing to find here right now.']; break;
            case 'dropwords': $r = $this->steps->dropWords($uid, $id) ? ['msg' => 'Your words are deleted.'] : ['error' => $bad]; break;
            case 'create_goal':
                [$ok, $msg] = $this->goals->createUserGoal($uid, $_POST);
                $r = $ok ? ['msg' => $msg] : ['error' => $msg];
                break;
            case 'log_progress':
                $targetGoalId = $id > 0 ? $id : (int) ($str('goal_id'));
                [$ok, $msg, $meta] = $this->goals->logUserProgress($uid, $targetGoalId, $_POST['valeur'] ?? '', $_POST['humeur'] ?? 3, $str('note'), $str('date_saisie'));
                if ($ok && !empty($meta['goal'])) {
                    $g = $meta['goal'];
                    $day = (string) ($meta['day'] ?? date('Y-m-d'));
                    $events = [];
                    $db = Database::getConnexion();
                    // Add a new flower/mark on the island for this goal's progress today
                    $slot = 'g' . (int) $g['id'] . ':' . $day;
                    $mk = $db->prepare("INSERT IGNORE INTO journey_marks (user_id, step_id, kind, day, slot, feeling, note) VALUES (?, NULL, 'done', ?, ?, ?, ?)");
                    $mk->execute([
                        $uid,
                        $day,
                        $slot,
                        isset($meta['mood']) ? (int) $meta['mood'] : null,
                        trim((string) ($meta['note'] ?? '')) !== '' ? mb_substr(trim((string) $meta['note']), 0, 400) : null,
                    ]);
                    $newFlower = $mk->rowCount() > 0;
                    if ($newFlower) {
                        $events[] = ['t' => 'mark', 'goal_id' => (int) $g['id']];
                    }
                    // When a goal reaches its target, lay a stepping stone and unlock island rewards
                    if (!empty($meta['reached'])) {
                        $themeMap = ['tabac' => 'cravings', 'alcool' => 'care', 'drogues' => 'care', 'autre' => 'progress'];
                        $stoneTheme = $themeMap[(string) ($g['categorie'] ?? 'autre')] ?? 'progress';
                        $ev = $this->world->layStone($uid, null, (int) $g['id'], (string) $g['titre'], $stoneTheme);
                        if ($ev) {
                            $events = array_merge($events, $ev);
                            if (($ev[0]['k'] ?? null) !== null) {
                                $events = array_merge($events, $this->world->rewards($uid, 'medium'));
                            }
                            $msg = 'Target reached for “' . $g['titre'] . '”! A new stepping stone was added to your island.';
                        }
                    } elseif ($newFlower) {
                        $msg = 'Progress saved! A new flower opened on your island for “' . $g['titre'] . '”.';
                    }
                    $updatedGoals = $this->goals->listUserGoalsWithProgress($uid);
                    $updatedGoal = null;
                    foreach ($updatedGoals as $ug) {
                        if ((int) $ug['id'] === (int) $g['id']) {
                            $updatedGoal = [
                                'id'    => (int) $ug['id'],
                                'pct'   => (int) $ug['pct'],
                                'stage' => (string) ($ug['stage'] ?? ''),
                                'statut' => (string) $ug['statut'],
                                'entry_count' => (int) $ug['entry_count'],
                            ];
                            break;
                        }
                    }
                    $r = ['msg' => $msg, 'events' => $events, 'goal' => $updatedGoal];
                } else {
                    $r = $ok ? ['msg' => $msg] : ['error' => $msg];
                }
                break;
            default: $r = ['error' => $bad];
        }
        $this->answer($r, empty($r['error']) ? 200 : 422);
    }

    /** @return never */
    private function answer(array $r, int $code = 200): void
    {
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            if (empty($r['error']) && !isset($r['ideas'])) { $r['state'] = $this->world->state($this->uid()); $r['appointments'] = $this->appointments($r['state']); }
            http_response_code($code); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
            echo json_encode($r + ['ok' => empty($r['error'])], JSON_UNESCAPED_UNICODE); exit;
        }
        if (!empty($r['error'])) { flash('error', $r['error']); } elseif (!empty($r['msg'])) { flash('success', $r['msg']); }
        $params = !empty($r['hard']) ? ['hard' => 1] : [];
        $backGoal = (int) ($_POST['back_goal'] ?? 0);
        if ($backGoal > 0) { $params['goal'] = $backGoal; }
        redirect('m3_index', $params);
    }

    /**
     * Shapes the existing 3D island state strictly from the real progress percentage (0..100%)
     * of a single Goal. Same island, same land, same camera — reversible in both directions.
     */
    private function goalIslandState(array $base, array $goal): array
    {
        $gState = $base;
        $c = WorldModel::catalogue();
        $pct = max(0, min(100, (int) ($goal['pct'] ?? 0)));
        $gid = (int) $goal['id'];

        $gState['name'] = (string) $goal['titre'];
        $gState['since'] = date('j F Y', strtotime((string) $goal['date_debut']));

        // Atmosphere: misty/sad at 0-19%, calm from 20-79%, bright & thriving at 80-100%
        $look = $base['look'] ?? ['season' => 'auto', 'weather' => 'auto', 'sky' => 'auto'];
        if ($pct < 20) {
            $look['weather'] = 'mist';
            $look['sky'] = 'night';
        } elseif ($pct < 40) {
            $look['weather'] = 'mist';
            $look['sky'] = 'dawn';
        } elseif ($pct < 75) {
            $look['weather'] = 'auto';
            $look['sky'] = 'day';
        } else {
            $look['weather'] = 'auto';
            $look['sky'] = 'auto';
        }
        $gState['look'] = $look;

        // Flowers / marks: scale proportionally with real pct (0 at 0%, up to 24 at 100%)
        $markCount = (int) round(($pct / 100) * 24);
        $marks = [];
        $entries = $goal['entries'] ?? [];
        for ($i = 0; $i < $markCount; $i++) {
            $mood = isset($entries[$i]['humeur']) ? (int) $entries[$i]['humeur'] : 3;
            $marks[] = ($mood === 1) ? 'hard' : 'done';
        }
        $gState['marks'] = $marks;

        // Stones: scale proportionally with real pct (0 at <15%, up to 6 at 100%)
        $stoneCount = $pct >= 100 ? 6 : ($pct >= 80 ? 4 : ($pct >= 60 ? 3 : ($pct >= 40 ? 2 : ($pct >= 20 ? 1 : 0))));
        $themeMap = ['tabac' => 'cravings', 'alcool' => 'care', 'drogues' => 'care', 'autre' => 'progress'];
        $theme = $themeMap[(string) ($goal['categorie'] ?? 'autre')] ?? 'progress';
        $stones = [];
        for ($i = 0; $i < $stoneCount; $i++) {
            $stones[] = [
                'id'      => 10000 + ($gid * 10) + $i,
                'k'       => 'wood',
                'title'   => (string) $goal['titre'],
                'theme'   => $theme,
                'date'    => date('j F Y', strtotime((string) ($entries[0]['date_saisie'] ?? $goal['date_debut']))),
                'words'   => (string) ($entries[0]['note'] ?? ''),
                'feeling' => isset($entries[0]['humeur']) ? (int) $entries[0]['humeur'] : null,
                'proof'   => 'number',
                'step'    => null,
            ];
        }
        $gState['stones'] = $stones;

        // Decorations & objects on the SAME island: appear progressively (and disappear when pct drops)
        $starterThings = array_values(array_filter(
            $base['things'] ?? [],
            static fn($t) => ($t['family'] ?? '') === 'start' && ($pct >= 20 || (int) ($t['inside'] ?? 0) === 1)
        ));
        $progressiveDecor = [
            [20, 'bed',        -2.1,  1.9],
            [40, 'pond',       -4.3,  3.3],
            [50, 'lights',     -3.3,  0.9],
            [60, 'campfire',    4.7,  4.1],
            [70, 'swing',      -6.1,  0.9],
            [80, 'sunflowers',  2.9,  6.6],
            [90, 'arch',        0.1,  5.4],
            [100, 'gazebo',     6.1,  1.2],
        ];
        $things = $starterThings;
        $idBase = 5000 + ($gid * 20);
        foreach ($progressiveDecor as $idx => [$minPct, $key, $x, $z]) {
            if ($pct >= $minPct && isset($c['things'][$key])) {
                $things[] = [
                    'id'     => $idBase + $idx,
                    'key'    => $key,
                    'name'   => $c['things'][$key][0],
                    'family' => $c['things'][$key][1] === 'start' ? 'start' : 'decor',
                    'inside' => 0,
                    'placed' => 1,
                    'x'      => $x,
                    'z'      => $z,
                    'rot'    => 0,
                ];
            }
        }
        $gState['things'] = $things;

        // Visitors (butterflies, snail, ducks, robin, fireflies, stork, balloon): scale with real pct
        $visitorSteps = [
            [25, 'butterflies'],
            [40, 'snail'],
            [55, 'ducks'],
            [70, 'robin'],
            [85, 'fireflies'],
            [100, 'stork'],
        ];
        $visitors = [];
        foreach ($visitorSteps as [$minPct, $vk]) {
            if ($pct >= $minPct && isset($c['visitor_text'][$vk])) {
                $visitors[] = [
                    'key'   => $vk,
                    'title' => $c['visitor_text'][$vk][0],
                    'text'  => $c['visitor_text'][$vk][1],
                ];
            }
        }
        $gState['visitors'] = $visitors;

        // Companions: stay modest at low %, more company as the goal grows
        $allPals = $base['pals'] ?? [$base['companion'] ?? 'cat'];
        $palCount = $pct >= 80 ? count($allPals) : ($pct >= 40 ? min(2, count($allPals)) : 1);
        $gState['pals'] = array_slice($allPals, 0, max(1, $palCount));

        // Keep only the matching step if one exists
        $gState['steps'] = array_values(array_filter(
            $base['steps'] ?? [],
            static fn($s) => strcasecmp((string) $s['title'], (string) $goal['titre']) === 0
        ));

        return $gState;
    }

    /** Steps that can be matched with a real appointment, only shown to the person, and only used if they tick the box. */
    private function appointments(?array $state): array
    {
        $out = [];
        foreach ($state['steps'] ?? [] as $s) {
            if (!$s['appointment']) { continue; }
            $a = $this->steps->appointmentFor($this->uid(), $this->steps->owned($this->uid(), $s['id']));
            if ($a) { $out[$s['id']] = date('j F', strtotime($a['date_rdv'])) . ', ' . $a['username']; }
        }
        return $out;
    }

    /** Local testing only: index.php?action=m3_index&world_preview=1..3 draws a later world on this computer and saves nothing. */
    private function preview(array $s): ?array
    {
        $n = filter_var($_GET['world_preview'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 3]]); if (!$n || !self::local()) { return null; }
        $c = WorldModel::catalogue(); $count = [1 => 4, 2 => 12, 3 => 24][$n]; $s['stones'] = []; $have = []; $th = array_keys($c['themes']); $i = 0;
        foreach ($c['places'] as $k => $p) { $have[$k] = 0; for ($j = 0; $j < $p[0] && $i < $count; $j++, $i++) { $have[$k]++; $s['stones'][] = ['id' => 900 + $i, 'k' => $k, 'title' => 'Sample goal ' . ($i + 1), 'theme' => $th[$i % 8], 'date' => 'sample', 'words' => '', 'feeling' => null, 'proof' => 'self', 'step' => null]; } }
        for (; $i < $count; $i++) { $s['stones'][] = ['id' => 900 + $i, 'k' => 'sky', 'title' => 'Sample goal ' . ($i + 1), 'theme' => $th[$i % 8], 'date' => 'sample', 'words' => '', 'feeling' => null, 'proof' => 'self', 'step' => null]; }
        $s['open'] = []; foreach ($c['places'] as $k => $p) { $s['places'][$k]['have'] = $have[$k]; $s['places'][$k]['open'] = $have[$k] >= $p[0]; if ($have[$k] >= $p[0]) { $s['open'][] = $k; } }
        $s['marks'] = []; for ($i = 0; $i < $count * 5; $i++) { $s['marks'][] = $i % 6 === 4 ? 'hard' : 'done'; }
        $s['visitors'] = array_map(static fn($k) => ['key' => $k, 'title' => $c['visitor_text'][$k][0], 'text' => $c['visitor_text'][$k][1]], array_slice(array_merge(...$c['visitors']), 0, [1 => 3, 2 => 6, 3 => 8][$n]));
        $s['pals'] = array_slice(array_values(array_unique(array_merge($s['pals'], ['owl', 'turtle', 'deer', 'nour']))), 0, 1 + $n);
        $where = ['pond' => [-4.3, 3.3], 'campfire' => [4.7, 4.1], 'arch' => [.1, 5.4], 'lights' => [-3.3, .9], 'swing' => [-6.1, .9], 'gazebo' => [6.1, 1.2], 'sunflowers' => [2.9, 6.6], 'glasshouse' => [-2.6, 6.2]]; $j = 700;
        foreach (array_slice($where, 0, [1 => 2, 2 => 5, 3 => 8][$n]) as $k => [$x, $z]) { $s['things'][] = ['id' => $j++, 'key' => $k, 'name' => $c['things'][$k][0], 'family' => 'decor', 'inside' => 0, 'placed' => 1, 'x' => $x, 'z' => $z, 'rot' => 0]; }
        $s['gift'] = null; $s['find'] = null; return $s;
    }
}
