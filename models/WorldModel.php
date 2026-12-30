<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/StepModel.php';

/**
 * Recovery Journey, "My world": one world per person. Every query is limited to that person.
 * The world only grows. Nothing here removes something because of a missed or difficult day.
 */
class WorldModel
{
    private PDO $db;
    private array $c;
    public function __construct(?PDO $db = null) { $this->db = $db ?? Database::getConnexion(); $this->c = self::catalogue(); }
    public static function catalogue(): array { static $c; return $c ??= require __DIR__ . '/../config/journey_world.php'; }

    private function all(string $sql, array $p): array { $s = $this->db->prepare($sql); $s->execute($p); return $s->fetchAll(PDO::FETCH_ASSOC); }
    private function run(string $sql, array $p): int { $s = $this->db->prepare($sql); $s->execute($p); return $s->rowCount(); }

    public function find(int $uid): ?array { return $this->all('SELECT * FROM journey_worlds WHERE user_id = ?', [$uid])[0] ?? null; }

    /** Checks the choices of the first visit. Returns [clean values, errors] */
    public function check(array $in): array
    {
        $c = $this->c; $err = [];
        $one = static function (string $k, array $list, string $d) use ($in) { $v = is_string($in[$k] ?? null) ? $in[$k] : $d; return array_key_exists($v, $list) ? $v : $d; };
        $text = static fn(string $k) => trim(preg_replace('/\s+/u', ' ', is_string($in[$k] ?? null) ? $in[$k] : '') ?? '');
        $d = ['land' => $one('land', $c['lands'], 'meadow'), 'home' => $one('home', $c['homes'], 'cottage'), 'roof' => $one('roof', $c['roofs'], 'terracotta'), 'door' => $one('door', $c['doors'], 'teal'),
            'companion' => $one('companion', array_flip($c['starters']), 'cat'), 'companion_name' => mb_substr($text('companion_name'), 0, 24), 'name' => $text('name'),
            'focus' => $one('focus', $c['focuses'], 'none'), 'care' => $one('care', ['yes' => 1, 'no' => 1, 'unsaid' => 1], 'unsaid')];
        $needs = is_array($in['needs'] ?? null) ? $in['needs'] : [];
        $d['needs'] = implode(',', array_slice(array_values(array_unique(array_filter($needs, static fn($n) => is_string($n) && isset($c['themes'][$n])))), 0, 3));
        if ($d['name'] === '') { $d['name'] = 'My island'; }
        if (mb_strlen($d['name']) > 40) { $err[] = 'The name can have 40 characters at most.'; }
        return [$d, $err];
    }

    public function create(int $uid, array $d): void
    {
        $this->db->beginTransaction();
        try {
            $d += ['seed' => random_int(1, 2000000000)];
            $cols = array_keys($d);
            $this->run('INSERT INTO journey_worlds (user_id,' . implode(',', $cols) . ') VALUES (?' . str_repeat(',?', count($cols)) . ')', array_merge([$uid], array_values($d)));
            foreach ($this->c['things'] as $k => $t) {
                if ($t[1] !== 'start') { continue; }
                $p = $this->c['start_places'][$k] ?? null;
                $this->run("INSERT INTO journey_things (user_id,item_key,source,placed,x,z,rot) VALUES (?,?,'start',?,?,?,?)", [$uid, $k, $p ? 1 : 0, $p[0] ?? 0, $p[1] ?? 0, $p[2] ?? 0]);
            }
            $this->run("INSERT INTO journey_things (user_id,item_key,source) VALUES (?,?,'start')", [$uid, 'pal_' . $d['companion']]);
            // number goals already reached before the world existed count too
            foreach ($this->all("SELECT id, titre, categorie FROM goals WHERE user_id = ? AND statut = 'atteint' ORDER BY id LIMIT 60", [$uid]) as $g) { $this->layStone($uid, null, (int) $g['id'], $g['titre'], 'progress'); }
            $this->db->commit();
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
    }

    /** Changes the look. Only known values are kept. */
    public function dress(int $uid, array $in): bool
    {
        $c = $this->c; $w = $this->find($uid); if (!$w) { return false; }
        $lists = ['land' => $c['lands'], 'home' => $c['homes'], 'roof' => $c['roofs'], 'door' => $c['doors'], 'wall' => $c['walls'], 'season' => $c['seasons'], 'weather' => $c['weathers'], 'sky' => $c['skies'], 'focus' => $c['focuses'], 'care' => ['yes' => 1, 'no' => 1, 'unsaid' => 1]];
        $set = [];
        foreach ($lists as $k => $list) { if (is_string($in[$k] ?? null) && array_key_exists($in[$k], $list)) { $set[$k] = $in[$k]; } }
        if (is_string($in['name'] ?? null)) { $n = trim(preg_replace('/\s+/u', ' ', $in['name']) ?? ''); if ($n !== '') { $set['name'] = mb_substr($n, 0, 40); } }
        if (is_string($in['companion_name'] ?? null)) { $set['companion_name'] = mb_substr(trim(preg_replace('/\s+/u', ' ', $in['companion_name']) ?? ''), 0, 24); }
        if (isset($in['needs_sent'])) { $set['needs'] = $this->check($in)[0]['needs']; }
        if (is_string($in['companion'] ?? null) && isset($c['companions'][$in['companion']])) {
            $k = $in['companion']; $own = $this->owned($uid);
            if (isset($own['pal_' . $k])) { $set['companion'] = $k; }
            elseif (in_array($k, $c['starters'], true)) { // the first companion can be swapped at any time
                $this->run("UPDATE journey_things SET item_key = ? WHERE user_id = ? AND source = 'start' AND item_key LIKE 'pal\\_%'", ['pal_' . $k, $uid]); $set['companion'] = $k;
            }
        }
        if (!$set) { return false; }
        $this->run('UPDATE journey_worlds SET ' . implode(',', array_map(static fn($k) => "$k = ?", array_keys($set))) . ' WHERE user_id = ?', array_merge(array_values($set), [$uid]));
        return true;
    }

    private function owned(int $uid): array { return array_column($this->all('SELECT * FROM journey_things WHERE user_id = ?', [$uid]), null, 'item_key'); }

    /** Places, moves or puts away an object. */
    public function place(int $uid, int $id, bool $placed, float $x, float $z, float $rot): bool
    {
        $t = $this->all('SELECT * FROM journey_things WHERE id = ? AND user_id = ?', [$id, $uid])[0] ?? null;
        if (!$t || !isset($this->c['things'][$t['item_key']])) { return false; }
        if (!is_finite($x) || !is_finite($z) || !is_finite($rot)) { return false; }
        $in = (bool) $this->c['things'][$t['item_key']][2];
        $lx = $in ? 3.5 : 9.8; $lz = $in ? 2.7 : 9.8;
        $x = max(-$lx, min($lx, $x)); $z = max(-$lz, min($lz, $z)); $rot = fmod($rot, 2 * M_PI);
        $this->run('UPDATE journey_things SET placed = ?, x = ?, z = ?, rot = ? WHERE id = ? AND user_id = ?', [$placed ? 1 : 0, round($x, 2), round($z, 2), round($rot, 2), $id, $uid]);
        return true;
    }

    // ---- the route: stones, shores and stars
    private function regionCounts(int $uid): array
    {
        $n = array_fill_keys(array_keys($this->c['places']), 0);
        foreach ($this->all('SELECT region, COUNT(*) n FROM journey_stones WHERE user_id = ? AND region IS NOT NULL GROUP BY region', [$uid]) as $r) { $n[$r['region']] = (int) $r['n']; }
        return $n;
    }
    public function openPlaces(array $counts): array { return array_values(array_filter(array_keys($this->c['places']), fn($k) => $counts[$k] >= $this->c['places'][$k][0])); }

    /** Chooses which shore to walk to. */
    public function path(int $uid, string $k): bool
    {
        if (!isset($this->c['places'][$k]) || in_array($k, $this->openPlaces($this->regionCounts($uid)), true)) { return false; }
        $this->run('UPDATE journey_worlds SET path = ? WHERE user_id = ?', [$k, $uid]);
        return true;
    }

    /** One stone for one finished step or number goal. At most three a day on the water; more are kept on the shelf. */
    public function layStone(int $uid, ?int $stepId, ?int $goalId, string $title, string $theme): array
    {
        $w = $this->find($uid); if (!$w) { return []; }
        $counts = $this->regionCounts($uid); $open = $this->openPlaces($counts);
        $today = (int) $this->all('SELECT COUNT(*) n FROM journey_stones WHERE user_id = ? AND region IS NOT NULL AND laid_at >= CURDATE()', [$uid])[0]['n'];
        $region = null;
        if ($today < 3 || $goalId !== null) {
            $region = ($w['path'] && !in_array($w['path'], $open, true)) ? $w['path'] : (array_values(array_diff(array_keys($this->c['places']), $open))[0] ?? 'sky');
        }
        $n = $this->run('INSERT IGNORE INTO journey_stones (user_id, step_id, goal_id, region, title, theme) VALUES (?,?,?,?,?,?)', [$uid, $stepId, $goalId, $region, mb_substr($title, 0, 120), $theme]);
        if (!$n) { return []; }
        $ev = [['t' => 'stone', 'id' => (int) $this->db->lastInsertId(), 'k' => $region]];
        if ($region !== null && $region !== 'sky') {
            $left = $this->c['places'][$region][0] - $counts[$region] - 1;
            if ($left <= 0) {
                $this->run('UPDATE journey_worlds SET path = NULL WHERE user_id = ?', [$uid]);
                $ev[] = ['t' => 'open', 'k' => $region, 'title' => $this->c['places'][$region][1], 'text' => $this->c['places'][$region][2]];
            } elseif ($w['path'] !== $region) { $this->run('UPDATE journey_worlds SET path = ? WHERE user_id = ?', [$region, $uid]); }
        }
        return $ev;
    }

    /** What a finished step brings: a visitor at some moments, and often a gift to choose. */
    public function rewards(int $uid, string $size): array
    {
        $w = $this->find($uid); $n = (int) $this->all('SELECT COUNT(*) n FROM journey_stones WHERE user_id = ? AND region IS NOT NULL', [$uid])[0]['n']; $ev = [];
        $i = array_search($n, $this->c['visitor_at'], true);
        if ($i !== false) { $k = $this->visitorOrder((int) $w['seed'])[$i]; [$t, $x] = $this->c['visitor_text'][$k]; $ev[] = ['t' => 'visitor', 'k' => $k, 'title' => $t, 'text' => $x]; }
        if (($n % 2 === 1 || $size === 'big') && $this->giveGift($uid)) { $ev[] = ['t' => 'gift']; }
        return $ev;
    }
    public function visitorOrder(int $seed): array
    {
        $out = []; $s = $seed;
        foreach ($this->c['visitors'] as $group) { while ($group) { $s = ($s * 48271) % 2147483647; $i = $s % count($group); $out[] = $group[$i]; array_splice($group, $i, 1); } }
        return $out;
    }
    /** Three things of three different kinds, never something already owned or already waiting. */
    private function giveGift(int $uid): bool
    {
        $have = array_keys($this->owned($uid)); $c = $this->c;
        foreach ($this->all('SELECT options FROM journey_gifts WHERE user_id = ? AND chosen IS NULL', [$uid]) as $g) { $have = array_merge($have, explode(',', $g['options'])); }
        $pool = ['pal' => [], 'decor' => [], 'home' => [], 'nature' => []];
        foreach ($c['companions'] as $k => $_) { if (!in_array('pal_' . $k, $have, true)) { $pool['pal'][] = 'pal_' . $k; } }
        foreach ($c['things'] as $k => $t) { if ($t[1] !== 'start' && !in_array($k, $have, true)) { $pool[$t[1]][] = $k; } }
        $pick = []; $rare = array_merge($pool['decor'], $pool['home']);
        foreach ([$pool['pal'], $rare, $pool['nature']] as $list) { if ($list) { $pick[] = $list[random_int(0, count($list) - 1)]; } }
        $rest = array_values(array_diff(array_merge(...array_values($pool)), $pick));
        while (count($pick) < 3 && $rest) { $i = random_int(0, count($rest) - 1); $pick[] = $rest[$i]; array_splice($rest, $i, 1); }
        if (!$pick) { return false; }
        $this->run('INSERT INTO journey_gifts (user_id, options) VALUES (?,?)', [$uid, implode(',', $pick)]);
        return true;
    }
    public function chooseGift(int $uid, int $id, string $key): ?array
    {
        $this->db->beginTransaction();
        try {
            $g = $this->all('SELECT * FROM journey_gifts WHERE id = ? AND user_id = ? AND chosen IS NULL FOR UPDATE', [$id, $uid])[0] ?? null;
            if (!$g || !in_array($key, explode(',', $g['options']), true)) { $this->db->rollBack(); return null; }
            $this->run('UPDATE journey_gifts SET chosen = ?, chosen_at = NOW() WHERE id = ? AND user_id = ?', [$key, $id, $uid]);
            $this->run("INSERT IGNORE INTO journey_things (user_id, item_key, source) VALUES (?,?,'gift')", [$uid, $key]);
            $this->db->commit();
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
        return ['t' => 'got', 'key' => $key, 'pal' => str_starts_with($key, 'pal_')];
    }

    /** One small thing is hidden at a time. The next one arrives after the next finished step. */
    private function hidden(int $uid, array $own, int $stones, int $seed): ?array
    {
        $found = count(array_filter(array_keys($own), static fn($k) => str_starts_with($k, 'find_'))); $keys = array_keys($this->c['finds']);
        if ($found >= count($keys) || $found > $stones) { return null; }
        $rest = array_values(array_filter($keys, static fn($k) => !isset($own['find_' . $k])));
        return ['key' => $rest[$seed % count($rest)], 'n' => $found];
    }
    public function pickUp(int $uid): ?array
    {
        $w = $this->find($uid); if (!$w) { return null; }
        $f = $this->hidden($uid, $this->owned($uid), $this->stoneCount($uid), (int) $w['seed']); if (!$f) { return null; }
        if (!$this->run("INSERT IGNORE INTO journey_things (user_id, item_key, source) VALUES (?,?,'found')", [$uid, 'find_' . $f['key']])) { return null; }
        [$t, $x] = $this->c['finds'][$f['key']];
        return ['t' => 'found', 'key' => $f['key'], 'title' => $t, 'text' => $x];
    }
    private function stoneCount(int $uid): int { return (int) $this->all('SELECT COUNT(*) n FROM journey_stones WHERE user_id = ?', [$uid])[0]['n']; }

    /** Everything the page needs to draw this person's world. */
    public function state(int $uid): ?array
    {
        $w = $this->find($uid); if (!$w) { return null; } $c = $this->c; $own = $this->owned($uid);
        $stones = array_map(static fn($s) => ['id' => (int) $s['id'], 'k' => $s['region'], 'title' => $s['title'], 'theme' => $s['theme'], 'date' => date('j F Y', strtotime($s['laid_at'])), 'words' => (string) $s['words'], 'feeling' => $s['feeling'] === null ? null : (int) $s['feeling'], 'proof' => $s['step_id'] || !$s['goal_id'] ? ($s['proof'] ?? 'self') : 'number', 'step' => $s['step_id'] ? (int) $s['step_id'] : null],
            $this->all('SELECT s.*, p.words, p.feeling, p.proof FROM journey_stones s LEFT JOIN journey_steps p ON p.id = s.step_id AND p.user_id = s.user_id WHERE s.user_id = ? ORDER BY s.id', [$uid]));
        $counts = $this->regionCounts($uid); $open = $this->openPlaces($counts); $onWater = count(array_filter($stones, static fn($s) => $s['k'] !== null));
        $places = []; foreach ($c['places'] as $k => $p) { $places[$k] = ['need' => $p[0], 'have' => min($p[0], $counts[$k]), 'name' => $p[1], 'text' => $p[2], 'open' => in_array($k, $open, true)]; }
        $things = []; $pals = []; $finds = [];
        foreach ($own as $k => $t) {
            if (str_starts_with($k, 'pal_')) { $pals[] = substr($k, 4); }
            elseif (str_starts_with($k, 'find_')) { $f = substr($k, 5); if (isset($c['finds'][$f])) { $finds[] = ['key' => $f, 'title' => $c['finds'][$f][0], 'text' => $c['finds'][$f][1]]; } }
            elseif (isset($c['things'][$k])) { $things[] = ['id' => (int) $t['id'], 'key' => $k, 'name' => $c['things'][$k][0], 'family' => $c['things'][$k][1], 'inside' => (int) $c['things'][$k][2], 'placed' => (int) $t['placed'], 'x' => (float) $t['x'], 'z' => (float) $t['z'], 'rot' => (float) $t['rot']]; }
        }
        $gift = null; $g = $this->all('SELECT * FROM journey_gifts WHERE user_id = ? AND chosen IS NULL ORDER BY id LIMIT 1', [$uid])[0] ?? null;
        if ($g) { $gift = ['id' => (int) $g['id'], 'options' => array_map(static function ($k) use ($c) { $p = str_starts_with($k, 'pal_'); $n = $p ? substr($k, 4) : $k; return ['key' => $k, 'kind' => $p ? 'pal' : 'thing', 'name' => $p ? $c['companions'][$n] : $c['things'][$n][0], 'family' => $p ? 'A new companion' : ['decor' => 'For the garden', 'home' => $c['things'][$n][2] ? 'For the inside of your home' : 'A new part of your home', 'nature' => 'A piece of nature'][$c['things'][$n][1]]]; }, explode(',', $g['options']))]; }
        $visits = array_slice($this->visitorOrder((int) $w['seed']), 0, count(array_filter($c['visitor_at'], static fn($n) => $n <= $onWater)));
        $marks = $this->all('SELECT kind, day FROM journey_marks WHERE user_id = ? ORDER BY day, id', [$uid]);
        $steps = new StepModel($this->db);
        return ['name' => $w['name'], 'land' => $w['land'], 'home' => $w['home'], 'roof' => $w['roof'], 'door' => $w['door'], 'wall' => $w['wall'], 'companion' => $w['companion'], 'companionName' => $w['companion_name'] !== '' ? $w['companion_name'] : $c['companions'][$w['companion']], 'look' => ['season' => $w['season'], 'weather' => $w['weather'], 'sky' => $w['sky']],
            'path' => $w['path'], 'places' => $places, 'open' => $open, 'stones' => $stones, 'marks' => array_column($marks, 'kind'), 'steps' => $steps->current($uid), 'things' => $things, 'pals' => $pals, 'finds' => $finds,
            'visitors' => array_map(static fn($k) => ['key' => $k, 'title' => $c['visitor_text'][$k][0], 'text' => $c['visitor_text'][$k][1]], $visits), 'find' => $this->hidden($uid, $own, count($stones), (int) $w['seed']), 'gift' => $gift,
            'hardToday' => (bool) $this->all("SELECT 1 a FROM journey_marks WHERE user_id = ? AND slot = ?", [$uid, 'h:' . date('Y-m-d')]), 'focus' => $w['focus'], 'needs' => $w['needs'] === '' ? [] : explode(',', $w['needs']), 'care' => $w['care'], 'since' => date('j F Y', strtotime($w['created_at']))];
    }
}
