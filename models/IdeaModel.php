<?php
declare(strict_types=1);

/** The goals KHOTWA suggests in My world: the list written in config/journey_steps.php, plus what the team changed or added (table journey_ideas). */
class IdeaModel
{
    private PDO $db;
    public function __construct() { $this->db = Database::getConnexion(); }

    /** The list as first written. code => [title, why, theme, focus, size, rhythm, times, ask, question, dims] */
    public static function original(): array { static $s; return $s ??= require __DIR__ . '/../config/journey_steps.php'; }
    private static function saved(): array
    {
        try { return Database::getConnexion()->query('SELECT * FROM journey_ideas ORDER BY updated_at')->fetchAll(PDO::FETCH_ASSOC); }
        catch (PDOException $e) { return []; } // table not installed yet: the original list still works
    }
    private static function row(array $r): array { return [$r['title'], $r['why'], $r['theme'], $r['focus'], $r['size'], $r['rhythm'], (int) $r['times'], $r['ask'], $r['question'], $r['dims']]; }

    /** What members can be offered today, in the original format. */
    public static function live(): array
    {
        $out = self::original();
        foreach (self::saved() as $r) { if ((int) $r['active']) { $out[$r['code']] = self::row($r); } else { unset($out[$r['code']]); } }
        return $out;
    }

    /** Everything, for the back office. state: original, edited or own. */
    public function all(): array
    {
        $keys = ['title', 'why', 'theme', 'focus', 'size', 'rhythm', 'times', 'ask', 'question', 'dims']; $base = self::original(); $out = [];
        foreach ($base as $k => $v) { $out[$k] = array_combine($keys, $v) + ['code' => $k, 'active' => 1, 'state' => 'original']; }
        foreach (self::saved() as $r) {
            $new = array_combine($keys, self::row($r)); $o = isset($base[$r['code']]) ? array_combine($keys, $base[$r['code']]) : null;
            $out[$r['code']] = $new + ['code' => $r['code'], 'active' => (int) $r['active'], 'state' => $o === null ? 'own' : ($o == $new ? 'original' : 'edited')];
        }
        return $out;
    }
    public function find(string $code): ?array { return $this->all()[$code] ?? null; }

    public function save(array $d): void
    {
        $this->db->prepare('INSERT INTO journey_ideas (code,title,why,theme,focus,size,rhythm,times,ask,question,dims,active) VALUES (:code,:title,:why,:theme,:focus,:size,:rhythm,:times,:ask,:question,:dims,:active)
            ON DUPLICATE KEY UPDATE title=VALUES(title),why=VALUES(why),theme=VALUES(theme),focus=VALUES(focus),size=VALUES(size),rhythm=VALUES(rhythm),times=VALUES(times),ask=VALUES(ask),question=VALUES(question),dims=VALUES(dims),active=VALUES(active)')
            ->execute(array_intersect_key($d, array_flip(['code', 'title', 'why', 'theme', 'focus', 'size', 'rhythm', 'times', 'ask', 'question', 'dims', 'active'])));
    }
    /** Own goals disappear, original ones come back as first written. Goals already in a member's garden are copies and stay. */
    public function drop(string $code): bool { $s = $this->db->prepare('DELETE FROM journey_ideas WHERE code = ?'); $s->execute([$code]); return $s->rowCount() > 0; }

    /** Members who picked each goal, and members who finished it. Hidden until enough members have a world. */
    public function use(): array
    {
        $r = []; foreach ($this->db->query("SELECT idea, COUNT(DISTINCT user_id) n, COUNT(DISTINCT IF(status = 'done', user_id, NULL)) d FROM journey_steps WHERE idea IS NOT NULL GROUP BY idea") as $x) { $r[$x['idea']] = [(int) $x['n'], (int) $x['d']]; }
        return $r;
    }

    /** Totals only: no name, no note, no single member. */
    public function overview(int $min): array
    {
        $one = fn(string $q): int => (int) $this->db->query($q)->fetchColumn(); $worlds = $one('SELECT COUNT(*) FROM journey_worlds');
        $months = []; for ($i = 5; $i >= 0; $i--) { $months[date('Y-m', strtotime("first day of -$i month"))] = 0; }
        foreach ($this->db->query("SELECT DATE_FORMAT(done_at, '%Y-%m') m, COUNT(*) n FROM journey_steps WHERE status = 'done' GROUP BY m") as $x) { if (isset($months[$x['m']])) { $months[$x['m']] = (int) $x['n']; } }
        $group = function (string $q) use ($min): array { $o = []; foreach ($this->db->query($q) as $x) { $o[$x['k']] = (int) $x['u'] >= $min ? (int) $x['n'] : null; } return $o; };
        return [
            'worlds' => $worlds, 'months' => $months,
            'active' => $one("SELECT COUNT(DISTINCT user_id) FROM journey_marks WHERE day >= CURDATE() - INTERVAL 30 DAY"),
            'current' => $one("SELECT COUNT(*) FROM journey_steps WHERE status IN ('active','resting')"),
            'done' => $one("SELECT COUNT(*) FROM journey_steps WHERE status = 'done'"),
            'letGo' => $one("SELECT COUNT(*) FROM journey_steps WHERE status = 'let_go'"),
            'written' => $one('SELECT COUNT(*) FROM journey_steps WHERE idea IS NULL'), 'steps' => $one('SELECT COUNT(*) FROM journey_steps'),
            'themes' => $group("SELECT theme k, COUNT(*) n, COUNT(DISTINCT user_id) u FROM journey_steps WHERE status = 'done' GROUP BY theme"),
            'focus' => $group('SELECT focus k, COUNT(*) n, COUNT(*) u FROM journey_worlds GROUP BY focus'),
        ];
    }
}
