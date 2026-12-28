<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/IdeaModel.php';
require_once __DIR__ . '/SmartModel.php';
require_once __DIR__ . '/GoalModel.php';

/** The goals ("steps") of My world: suggestions, daily marks, finishing, resting. */
class StepModel
{
    public const MAX_ACTIVE = 5;
    private PDO $db;
    public function __construct(?PDO $db = null) { $this->db = $db ?? Database::getConnexion(); }
    public static function ideas(): array { static $s; return $s ??= IdeaModel::live(); }
    private function all(string $sql, array $p): array { $s = $this->db->prepare($sql); $s->execute($p); return $s->fetchAll(PDO::FETCH_ASSOC); }
    private function run(string $sql, array $p): int { $s = $this->db->prepare($sql); $s->execute($p); return $s->rowCount(); }

    public function owned(int $uid, int $id): ?array { return $this->all('SELECT * FROM journey_steps WHERE id = ? AND user_id = ?', [$id, $uid])[0] ?? null; }
    private static function slot(array $s): string { return 's' . $s['id'] . ':' . ($s['rhythm'] === 'weekly' ? date('o-\WW') : date('Y-m-d')); }

    public function current(int $uid): array
    {
        $rows = $this->all("SELECT s.*, (SELECT COUNT(*) FROM journey_marks m WHERE m.step_id = s.id) n FROM journey_steps s WHERE s.user_id = ? AND s.status IN ('active','resting') ORDER BY s.id", [$uid]);
        $slots = array_column($this->all('SELECT slot FROM journey_marks WHERE user_id = ? AND day >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)', [$uid]), 'slot');
        return array_map(static function ($s) use ($slots) {
            $n = (int) $s['n']; $t = (int) $s['times'];
            return ['id' => (int) $s['id'], 'title' => $s['title'], 'why' => $s['why'], 'theme' => $s['theme'], 'size' => $s['size'], 'rhythm' => $s['rhythm'], 'times' => $t, 'n' => $n, 'p' => $t > 0 && $s['rhythm'] !== 'once' ? min(1, $n / $t) : 0, 'rest' => $s['status'] === 'resting',
                'now' => in_array(self::slot($s), $slots, true), 'ready' => $s['rhythm'] === 'once' || $n >= $t, 'early' => $s['rhythm'] !== 'once' && $n < $t && $n * 2 >= $t, 'ask' => $s['ask'], 'question' => $s['question'], 'until' => $s['until'], 'untilText' => $s['until'] ? date('j F', strtotime($s['until'])) : '', 'appointment' => $s['idea'] === 'go_appointment'];
        }, $rows);
    }
    public function activeCount(int $uid): int { return (int) $this->all("SELECT COUNT(*) n FROM journey_steps WHERE user_id = ? AND status IN ('active','resting')", [$uid])[0]['n']; }

    /** The latest self-assessment, reduced to what is useful here. */
    private function assessment(int $uid): ?array
    {
        $a = $this->all('SELECT categorie, niveau, alerte, profil, created_at FROM assessments WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 1', [$uid])[0] ?? null; if (!$a) { return null; }
        $dim = []; $p = json_decode((string) $a['profil'], true); foreach ((is_array($p) ? $p['dimensions'] ?? [] : []) as $k => $v) { $dim[$k] = (float) ($v['pct'] ?? 0); }
        return ['cat' => $a['categorie'], 'high' => $a['niveau'] === 'eleve' || (int) $a['alerte'] === 1, 'dim' => $dim, 'day' => date('j F', strtotime($a['created_at']))];
    }

    /** Suggestions that fit this person, each with the reason it is there. */
    public function suggest(int $uid, array $world, string $theme = '', int $max = 6): array
    {
        $a = $this->assessment($uid); $needs = $world['needs'] === '' ? [] : explode(',', $world['needs']); $themes = WorldModel::catalogue()['themes'];
        $names = ['stress' => 'stress', 'ennui' => 'boredom', 'controle' => 'keeping control', 'social' => 'other people', 'pression' => 'pressure from others', 'frequence' => 'how often it happens', 'consequences' => 'the effects on your life', 'maintien' => 'keeping going', 'isolement' => 'feeling alone', 'activite' => 'staying active'];
        $done = array_column($this->all("SELECT idea, MAX(COALESCE(done_at, created_at)) d, MAX(status IN ('active','resting')) a FROM journey_steps WHERE user_id = ? AND idea IS NOT NULL GROUP BY idea", [$uid]), null, 'idea');
        $count = (int) $this->all("SELECT COUNT(*) n FROM journey_steps WHERE user_id = ? AND status = 'done'", [$uid])[0]['n'];
        // what suits this person (Thompson Sampling, computed by the Python service)
        $smart = new SmartModel($this->db); $draws = null; $sc = [];
        if ($smart->ready()) { $sc = $smart->themeScores($uid, array_keys($themes)); $draws = $smart->draws($uid, $sc); }
        $out = [];
        foreach (self::ideas() as $k => [$title, $why, $th, $focus, $size, $rhythm, $times, $ask, $q, $dims]) {
            if ($theme !== '' && $th !== $theme) { continue; }
            if ($focus !== '' && $focus !== $world['focus']) { continue; }
            if (isset($done[$k]) && ((int) $done[$k]['a'] === 1 || strtotime($done[$k]['d']) > time() - 21 * 86400)) { continue; }
            $s = (crc32($k . date('Y-m-d') . $uid) % 100) / 100; $because = '';
            if ($focus !== '') { $s += 2; }
            if (in_array($th, $needs, true)) { $s += 3; $because = 'You asked for help with “' . mb_strtolower($themes[$th]) . '”.'; }
            if ($a) {
                $best = 0; foreach (explode(',', $dims) as $d) { if (($a['dim'][$d] ?? 0) >= 50 && $a['dim'][$d] > $best) { $best = $a['dim'][$d]; $bd = $d; } }
                if ($best) { $s += $best / 30; $because = 'Your self-assessment of ' . $a['day'] . ' pointed to ' . $names[$bd] . '.'; }
                if ($a['high'] && $th === 'care') { $s += 6; $because = 'Your last self-assessment suggests that a professional could really help.'; }
                if ($a['high'] && $size === 'big') { continue; }
            }
            if ($th === 'care' && $world['care'] === 'yes' && in_array($k, ['look_pros', 'alcohol_talk', 'substance_talk'], true)) { $s -= 3; }
            if ($th === 'care' && $world['care'] === 'no' && in_array($world['focus'], ['alcool', 'drogues'], true)) { $s += 2; }
            if ($size === 'medium') { $s += $count >= 3 ? .6 : -1.5; }
            if ($size === 'big') { $s += $count >= 8 ? .8 : -3; }
            if ($draws !== null) {
                $s += 4 * (float) ($draws[$th] ?? .5);
                [$win, $loss] = $sc[$th] ?? [0, 0];
                // not only easy goals: after three finished ones of a kind, a slightly bigger one comes forward
                if ($win >= 3 && $size === 'medium') { $s += 1.5; if ($because === '') { $because = 'You are ready for a slightly bigger step.'; } }
                if ($because === '' && $win >= 2 && $win > $loss) { $because = 'You often finish goals like this one.'; }
                if ($because === '' && $win + $loss == 0 && $count > 0) { $because = 'Something new to try.'; }
            }
            $out[] = ['idea' => $k, 'title' => $title, 'why' => $why, 'theme' => $th, 'size' => $size, 'rhythm' => $rhythm, 'times' => $times, 'because' => $because ?: ($focus !== '' ? 'It fits what you are working on.' : ''), 's' => $s];
        }
        usort($out, static fn($x, $y) => $y['s'] <=> $x['s']);
        if ($theme === '') { // a varied first choice: one per theme first
            $seen = []; $first = []; $rest = []; $per = $draws === null ? 1 : 2; foreach ($out as $o) { $seen[$o['theme']] = ($seen[$o['theme']] ?? 0) + 1; if ($seen[$o['theme']] > $per) { $rest[] = $o; } else { $first[] = $o; } } $out = array_merge($first, $rest);
        }
        $list = array_slice($out, 0, $max);
        // keep at least one step that is not small once the person has finished a few
        if ($draws !== null && $theme === '' && $count >= 3 && $list && !array_filter($list, static fn($o) => $o['size'] !== 'small')) {
            foreach ($out as $o) { if ($o['size'] === 'medium') { $list[count($list) - 1] = $o; break; } }
        }
        if ($smart->ready()) { $smart->shown($uid, $list); }
        return array_map(static function ($o) { unset($o['s']); return $o; }, $list);
    }

    public function adopt(int $uid, string $idea, array $world): string
    {
        $i = self::ideas()[$idea] ?? null; if (!$i || ($i[3] !== '' && $i[3] !== $world['focus'])) { return 'This goal is not available.'; }
        if ($this->activeCount($uid) >= self::MAX_ACTIVE) { return 'You already have five goals. Finish one, or let one go, before adding another.'; }
        if ($this->all("SELECT 1 a FROM journey_steps WHERE user_id = ? AND idea = ? AND status IN ('active','resting')", [$uid, $idea])) { return 'This goal is already in your garden.'; }
        $this->insert($uid, $idea, $i[0], $i[1], $i[2], $i[4], $i[5], $i[6], $i[7], $i[8], null, (string) ($world['focus'] ?? 'none')); return '';
    }
    private function insert(int $uid, ?string $idea, string $title, string $why, string $theme, string $size, string $rhythm, int $times, string $ask, string $q, ?string $until, string $focus = 'none'): void
    {
        $this->run('INSERT INTO journey_steps (user_id,idea,title,why,theme,size,rhythm,times,ask,question,until) VALUES (?,?,?,?,?,?,?,?,?,?,?)', [$uid, $idea, $title, $why, $theme, $size, $rhythm, $times, $ask, $q, $until]);
        try {
            (new GoalModel($this->db))->ensureForStep($uid, [
                'title' => $title, 'why' => $why, 'theme' => $theme, 'rhythm' => $rhythm,
                'times' => $times, 'until' => $until, 'status' => 'active', 'created_at' => date('Y-m-d H:i:s'),
            ], $focus);
        } catch (Throwable $e) {
            error_log('Goal sync on insert failed: ' . $e->getMessage());
        }
    }

    /** Words that sound like stopping alone. For alcohol and substances this needs a safety message first. */
    public static function risky(string $title, string $focus): bool
    {
        $stop = '/\b(stop\w*|quit\w*|detox\w*|cold turkey|give up|giving up|(stay|get|be|days?) clean|clean days?|sober|zero|no more|withdraw\w*|taper\w*|arr[eê]t\w*|sevr\w*|stopper)\b/iu';
        $what = '/\b(alcohol\w*|drink\w*|beer|wine|vodka|drugs?|pills?|medic\w*|cocaine|heroin|opio\w*|benzo\w*|subutex|methadone|tramadol|lyrica|ecstasy|cannabis|weed|using|substance\w*|alcool|boire|drogues?|cachets?|m[eé]dicament\w*)\b/iu';
        return (bool) preg_match($stop, $title) && (preg_match($what, $title) || in_array($focus, ['alcool', 'drogues'], true));
    }

    /** A goal in the person's own words. Returns [error, needs a safety check first] */
    public function write(int $uid, array $in, array $world): array
    {
        $s = static fn(string $k) => trim(is_string($in[$k] ?? null) ? $in[$k] : '');
        $title = preg_replace('/\s+/u', ' ', $s('title')); $why = $s('why'); $theme = $s('theme'); $rhythm = $s('rhythm') ?: 'once'; $times = (int) $s('times'); $ask = $s('ask') ?: 'simple'; $q = $s('question'); $until = $s('until');
        if ($title === '' || mb_strlen($title) > 120) { return ['Write your goal in a few words (120 characters at most).', false]; }
        if (mb_strlen($why) > 400 || mb_strlen($q) > 200) { return ['That text is a little too long.', false]; }
        if (!isset(WorldModel::catalogue()['themes'][$theme])) { return ['Choose what this goal is about.', false]; }
        if (!in_array($rhythm, ['once', 'daily', 'weekly'], true) || !in_array($ask, ['simple', 'question', 'feeling', 'note'], true)) { return ['Please choose one of the options.', false]; }
        if ($rhythm === 'once') { $times = 1; } elseif ($times < 2 || $times > ($rhythm === 'weekly' ? 12 : 60)) { return [$rhythm === 'weekly' ? 'Choose between 2 and 12 weeks.' : 'Choose between 2 and 60 days.', false]; }
        if ($until !== '') { $d = DateTime::createFromFormat('Y-m-d', $until); if (!$d || $d->format('Y-m-d') !== $until || $until < date('Y-m-d') || $until > date('Y-m-d', strtotime('+2 years'))) { return ['Choose a date from today on, or leave it empty.', false]; } }
        if ($this->activeCount($uid) >= self::MAX_ACTIVE) { return ['You already have five goals. Finish one, or let one go, before adding another.', false]; }
        if (self::risky($title . ' ' . $why, $world['focus']) && empty($in['safe'])) { return ['', true]; }
        $size = $rhythm === 'weekly' || $times > 9 ? 'big' : ($times > 3 ? 'medium' : 'small');
        $this->insert($uid, null, $title, $why, $theme, $size, $rhythm, $times, $ask, $ask === 'question' && $q === '' ? 'What do you want to remember?' : $q, $until ?: null, (string) ($world['focus'] ?? 'none'));
        return ['', false];
    }

    /** Done today (or this week). The same day never counts twice. */
    public function mark(int $uid, int $id): string
    {
        $s = $this->owned($uid, $id); if (!$s || $s['status'] !== 'active' || $s['rhythm'] === 'once') { return 'This goal cannot be marked right now.'; }
        $inserted = $this->run("INSERT IGNORE INTO journey_marks (user_id, step_id, kind, day, slot) VALUES (?,?,'done',CURDATE(),?)", [$uid, $id, self::slot($s)]);
        if (!$inserted) {
            return $s['rhythm'] === 'weekly' ? 'This week is already counted.' : 'Today is already counted.';
        }
        try {
            $gm = new GoalModel($this->db);
            $goalId = $gm->ensureForStep($uid, $s);
            $n = (int) $this->all('SELECT COUNT(*) n FROM journey_marks WHERE step_id = ?', [$id])[0]['n'];
            $gm->upsertProgress($uid, $goalId, (float) $n, $s['feeling'] !== null ? (int) $s['feeling'] : 3, null, date('Y-m-d'));
        } catch (Throwable $e) {
            error_log('Goal progress sync on mark failed: ' . $e->getMessage());
        }
        return '';
    }
    public function unmark(int $uid, int $id): bool
    {
        $s = $this->owned($uid, $id);
        $ok = $s && $s['status'] !== 'done' && $this->run('DELETE FROM journey_marks WHERE user_id = ? AND slot = ?', [$uid, self::slot($s)]) > 0;
        if ($ok && $s) {
            try {
                $gm = new GoalModel($this->db);
                $g = $gm->findForStep($uid, $s);
                if ($g) {
                    $gm->deleteProgressForDate($uid, (int) $g['id'], date('Y-m-d'));
                }
            } catch (Throwable $e) {
                error_log('Goal progress sync on unmark failed: ' . $e->getMessage());
            }
        }
        return $ok;
    }

    public function hard(int $uid, string $note): bool { return $this->run("INSERT INTO journey_marks (user_id, kind, day, slot, note) VALUES (?,'hard',CURDATE(),?,?) ON DUPLICATE KEY UPDATE note = IF(VALUES(note) = '' OR VALUES(note) IS NULL, note, VALUES(note))", [$uid, 'h:' . date('Y-m-d'), $note === '' ? null : mb_substr($note, 0, 400)]) === 1; }

    /** A past or present confirmed appointment that can support "I went to one appointment". */
    public function appointmentFor(int $uid, array $step): ?array
    {
        return $this->all("SELECT a.id, a.date_rdv, u.username FROM appointments a JOIN users u ON u.id = a.professional_id WHERE a.user_id = ? AND a.statut IN ('confirme','termine') AND TIMESTAMP(a.date_rdv, a.heure) <= NOW() AND a.date_rdv >= DATE_SUB(DATE(?), INTERVAL 7 DAY) ORDER BY a.date_rdv DESC LIMIT 1", [$uid, $step['created_at']])[0] ?? null;
    }

    /** Finishes a step: the words are kept, a stone is laid, the world answers. All or nothing. */
    public function finish(int $uid, int $id, array $in, WorldModel $world): array
    {
        $words = trim(is_string($in['words'] ?? null) ? $in['words'] : ''); $feel = filter_var($in['feeling'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        if (mb_strlen($words) > 600) { return ['error' => 'Your words can have 600 characters at most.']; }
        $this->db->beginTransaction();
        try {
            $s = $this->all('SELECT * FROM journey_steps WHERE id = ? AND user_id = ? FOR UPDATE', [$id, $uid])[0] ?? null;
            if (!$s || $s['status'] !== 'active') { $this->db->rollBack(); return ['error' => 'This goal is already finished or resting.']; }
            $n = (int) $this->all('SELECT COUNT(*) n FROM journey_marks WHERE step_id = ?', [$id])[0]['n'];
            if ($s['rhythm'] !== 'once' && $n * 2 < (int) $s['times']) { $this->db->rollBack(); return ['error' => 'Mark at least half of the days before finishing. You can also let this goal go.']; }
            $proof = 'self'; if (!empty($in['appointment']) && $s['idea'] === 'go_appointment' && $this->appointmentFor($uid, $s)) { $proof = 'appointment'; }
            $this->run("UPDATE journey_steps SET status = 'done', done_at = NOW(), words = ?, feeling = ?, proof = ? WHERE id = ?", [$words === '' ? null : $words, $feel ?: null, $proof, $id]);
            if ($s['rhythm'] === 'once') { $this->run("INSERT IGNORE INTO journey_marks (user_id, step_id, kind, day, slot) VALUES (?,?,'done',CURDATE(),?)", [$uid, $id, self::slot($s)]); }
            try {
                $gm = new GoalModel($this->db);
                $goalId = $gm->ensureForStep($uid, $s);
                $finalN = (int) $this->all('SELECT COUNT(*) n FROM journey_marks WHERE step_id = ?', [$id])[0]['n'];
                $gm->upsertProgress($uid, $goalId, (float) max($finalN, (int) $s['times']), $feel ?: 4, $words !== '' ? $words : null, date('Y-m-d'));
                $gm->syncStepStatus($uid, $s, 'done');
            } catch (Throwable $e) {
                error_log('Goal sync on finish failed: ' . $e->getMessage());
            }
            $ev = $world->layStone($uid, $id, null, $s['title'], $s['theme']);
            if ($ev && $ev[0]['k'] !== null) { $ev = array_merge($ev, $world->rewards($uid, $s['size'])); }
            $this->db->commit();
            return ['events' => $ev];
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
    }

    public function setStatus(int $uid, int $id, string $to): bool
    {
        $from = ['resting' => ['active'], 'active' => ['resting'], 'let_go' => ['active', 'resting']][$to] ?? null; $s = $this->owned($uid, $id);
        $ok = $from && $s && in_array($s['status'], $from, true) && $this->run('UPDATE journey_steps SET status = ? WHERE id = ? AND user_id = ?', [$to, $id, $uid]) > 0;
        if ($ok && $s) {
            try { (new GoalModel($this->db))->syncStepStatus($uid, $s, $to); } catch (Throwable $e) { error_log('Goal status sync failed: ' . $e->getMessage()); }
        }
        return $ok;
    }
    public function dropWords(int $uid, int $id): bool { return $this->run('UPDATE journey_steps SET words = NULL, feeling = NULL WHERE id = ? AND user_id = ?', [$id, $uid]) > 0; }

    /** Plain facts for the logbook, without scores. */
    public function log(int $uid): array
    {
        $one = fn(string $sql) => (int) $this->all($sql, [$uid])[0]['n'];
        return ['done' => $this->all("SELECT id, title, theme, words, feeling, proof, rhythm, times, done_at, (SELECT COUNT(*) FROM journey_marks m WHERE m.step_id = s.id) n FROM journey_steps s WHERE user_id = ? AND status = 'done' ORDER BY done_at DESC, id DESC LIMIT 60", [$uid]),
            'letGo' => $one("SELECT COUNT(*) n FROM journey_steps WHERE user_id = ? AND status = 'let_go'"), 'days' => $one('SELECT COUNT(DISTINCT day) n FROM journey_marks WHERE user_id = ?'), 'hard' => $one("SELECT COUNT(*) n FROM journey_marks WHERE user_id = ? AND kind = 'hard'"),
            'weeks' => $this->all("SELECT YEARWEEK(day, 3) w, MIN(day) d, SUM(kind = 'done') done, SUM(kind = 'hard') hard FROM journey_marks WHERE user_id = ? AND day >= DATE_SUB(CURDATE(), INTERVAL 83 DAY) GROUP BY w ORDER BY w", [$uid]),
            'themes' => $this->all("SELECT theme, COUNT(*) n FROM journey_steps WHERE user_id = ? AND status = 'done' GROUP BY theme ORDER BY n DESC", [$uid]),
            'hardNotes' => $this->all("SELECT day, note FROM journey_marks WHERE user_id = ? AND kind = 'hard' AND note IS NOT NULL ORDER BY day DESC LIMIT 12", [$uid])];
    }
}
