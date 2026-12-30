<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/LocalAiClient.php';

/** Smart features of the goals: what suits a person, when a goal may be finished, dates, letting go, periods. */
class SmartModel
{
    public const REASONS = ['not_for_me' => 'It is not for me', 'too_big' => 'It is too big for now', 'no_time' => 'I do not have the time', 'later' => 'Maybe later'];
    /** How much letting go says about the kind of goal. */
    private const WEIGHT = ['' => 1.0, 'not_for_me' => 1.0, 'too_big' => .5, 'no_time' => .25, 'later' => .25];
    private PDO $db;
    public function __construct(?PDO $db = null) { $this->db = $db ?? Database::getConnexion(); }

    private function all(string $sql, array $p): array { $s = $this->db->prepare($sql); $s->execute($p); return $s->fetchAll(PDO::FETCH_ASSOC); }
    private function run(string $sql, array $p): int { $s = $this->db->prepare($sql); $s->execute($p); return $s->rowCount(); }

    /** False until migration_journey_smart.sql has been run: the site then works as before. */
    public function ready(): bool
    {
        static $ok;
        if ($ok === null) { try { $this->db->query('SELECT 1 FROM journey_events LIMIT 1'); $this->db->query('SELECT 1 FROM journey_shown LIMIT 1'); $ok = true; } catch (PDOException $e) { $ok = false; } }
        return $ok;
    }

    // ---- 1. recommendations
    /** theme => [finished, let go or passed over] */
    public function themeScores(int $uid, array $themes): array
    {
        $out = array_fill_keys($themes, [0.0, 0.0]);
        foreach ($this->all("SELECT s.theme, s.status, (SELECT e.reason FROM journey_events e WHERE e.step_id = s.id AND e.kind = 'let_go' ORDER BY e.id DESC LIMIT 1) reason FROM journey_steps s WHERE s.user_id = ? AND s.status IN ('done','let_go')", [$uid]) as $r) {
            if (!isset($out[$r['theme']])) { continue; }
            if ($r['status'] === 'done') { $out[$r['theme']][0] += 1; } else { $out[$r['theme']][1] += self::WEIGHT[$r['reason'] ?? ''] ?? 1.0; }
        }
        // passed over: offered on a day when another goal was chosen, and never chosen since. A very small minus, at most 1 per theme.
        foreach ($this->all('SELECT h.theme, COUNT(DISTINCT h.idea) n FROM journey_shown h WHERE h.user_id = ?
            AND EXISTS (SELECT 1 FROM journey_steps a WHERE a.user_id = h.user_id AND a.idea IS NOT NULL AND DATE(a.created_at) = h.day)
            AND NOT EXISTS (SELECT 1 FROM journey_steps b WHERE b.user_id = h.user_id AND b.idea = h.idea) GROUP BY h.theme', [$uid]) as $r) {
            if (isset($out[$r['theme']])) { $out[$r['theme']][1] += min(1.0, (int) $r['n'] * .1); }
        }
        return $out;
    }

    /** Asks the Python service. null = not available, keep the usual order. */
    public function draws(int $uid, array $scores): ?array
    {
        $cfg = require __DIR__ . '/../config/journey_ai.php';
        $json = LocalAiClient::post('/recommend', ['themes' => $scores, 'seed' => crc32($uid . date('Y-m-d'))], $cfg['timeout']);
        return is_array($json['draws'] ?? null) ? $json['draws'] : null;
    }

    public function shown(int $uid, array $ideas): void
    {
        foreach ($ideas as $i) { $this->run('INSERT IGNORE INTO journey_shown (user_id, idea, theme, day) VALUES (?,?,?,CURDATE())', [$uid, $i['idea'], $i['theme']]); }
    }

    // ---- 2. goals in progress: prediction and dates
    public function goals(int $uid): array
    {
        $rows = $this->all("SELECT s.*, (SELECT COUNT(*) FROM journey_marks m WHERE m.step_id = s.id) n FROM journey_steps s WHERE s.user_id = ? AND s.status IN ('active','resting') ORDER BY s.id", [$uid]);
        $past = $this->all("SELECT size, GREATEST(1, DATEDIFF(done_at, created_at)) d FROM journey_steps WHERE user_id = ? AND status = 'done' AND rhythm = 'once'", [$uid]);
        $today = date('Y-m-d');
        return array_map(function ($s) use ($past, $today) {
            $s['eta'] = self::predict($s, array_map('intval', array_column(array_filter($past, static fn($p) => $p['size'] === $s['size']), 'd')), $today);
            $s['overdue'] = $s['until'] !== null && $s['until'] < $today;
            return $s;
        }, $rows);
    }

    /** Estimated finishing date (Y-m-d), or null while there is too little to say anything honest. */
    public static function predict(array $s, array $pastDays, string $today): ?string
    {
        if ($s['status'] !== 'active') { return null; }
        $start = new DateTimeImmutable(substr($s['created_at'], 0, 10)); $now = new DateTimeImmutable($today);
        if ($s['rhythm'] === 'once') { // usual time this person takes for a goal of this size
            if (count($pastDays) < 3) { return null; }
            sort($pastDays); $date = $start->modify('+' . $pastDays[intdiv(count($pastDays), 2)] . ' days')->format('Y-m-d');
            return $date >= $today ? $date : null;
        }
        $n = (int) $s['n']; $left = (int) $s['times'] - $n;
        if ($n < 2 || $left <= 0) { return null; }
        $unit = $s['rhythm'] === 'weekly' ? 7 : 1;
        $elapsed = intdiv((int) $start->diff($now)->days, $unit) + 1;
        $pace = min(1.0, $n / $elapsed); // share of days (or weeks) really marked
        return $now->modify('+' . ((int) ceil($left / $pace) * $unit) . ' days')->format('Y-m-d');
    }

    private function open(int $uid, int $id): ?array { return $this->all("SELECT * FROM journey_steps WHERE id = ? AND user_id = ? AND status IN ('active','resting')", [$id, $uid])[0] ?? null; }
    private function event(int $uid, int $id, string $kind, ?string $old = null, ?string $new = null, string $reason = ''): void
    {
        $this->run('INSERT INTO journey_events (user_id, step_id, kind, old_until, new_until, reason) VALUES (?,?,?,?,?,?)', [$uid, $id, $kind, $old, $new, $reason]);
    }

    /** More time: 7, 14 or 30 days after the later of today and the date. 0 removes the date. */
    public function extend(int $uid, int $id, int $days): bool
    {
        $s = $this->open($uid, $id);
        if (!$s || !in_array($days, [0, 7, 14, 30], true)) { return false; }
        $new = $days === 0 ? null : date('Y-m-d', strtotime(max(date('Y-m-d'), (string) $s['until']) . " +$days days"));
        if ($new !== null && $new > date('Y-m-d', strtotime('+2 years'))) { return false; }
        $this->run('UPDATE journey_steps SET until = ? WHERE id = ? AND user_id = ?', [$new, $id, $uid]);
        $this->event($uid, $id, 'extend', $s['until'], $new);
        return true;
    }

    // ---- 3. letting go and coming back
    public function noteLetGo(int $uid, int $id, string $reason): void { $this->event($uid, $id, 'let_go', null, null, isset(self::REASONS[$reason]) ? $reason : ''); }

    public function letGoList(int $uid): array { return $this->all("SELECT id, title FROM journey_steps WHERE user_id = ? AND status = 'let_go' ORDER BY id DESC LIMIT 10", [$uid]); }

    public function revive(int $uid, int $id, int $max): string
    {
        if ((int) $this->all("SELECT COUNT(*) n FROM journey_steps WHERE user_id = ? AND status IN ('active','resting')", [$uid])[0]['n'] >= $max) { return 'You already have five goals. Finish one, or let one go, before adding another.'; }
        if (!$this->run("UPDATE journey_steps SET status = 'active', until = NULL WHERE id = ? AND user_id = ? AND status = 'let_go'", [$id, $uid])) { return 'This could not be changed. Please reload the page.'; }
        $this->event($uid, $id, 'revive');
        return '';
    }

    // ---- 4. two periods side by side
    public function compare(int $uid, int $days): array
    {
        $at = static fn(int $back) => date('Y-m-d', strtotime("-$back days"));
        $period = function (string $from, string $to) use ($uid): array {
            $p = [$uid, $from, $to];
            $m = $this->all("SELECT COUNT(DISTINCT day) d, COALESCE(SUM(kind = 'done'),0) done, COALESCE(SUM(kind = 'hard'),0) hard FROM journey_marks WHERE user_id = ? AND day BETWEEN ? AND ?", $p)[0];
            $one = fn(string $col, string $extra) => (int) $this->all("SELECT COUNT(*) n FROM journey_steps WHERE user_id = ? AND DATE($col) BETWEEN ? AND ? $extra", $p)[0]['n'];
            return ['Days you took care of yourself' => (int) $m['d'], 'Things you did' => (int) $m['done'], 'Goals started' => $one('created_at', ''), 'Goals finished' => $one('done_at', "AND status = 'done'"), 'Hard days noted' => (int) $m['hard']];
        };
        return ['now' => $period($at($days - 1), $at(0)), 'before' => $period($at(2 * $days - 1), $at($days))];
    }
}
