<?php
declare(strict_types=1);
require_once __DIR__ . '/LocalAiClient.php';

/** Gathers ONE person's data (always by the session's user id), without names or free text, for the analysis. */
final class IntelligenceModel
{
    public function __construct(private PDO $db) {}

    private function rows(string $sql, int $uid): array
    {
        try { $s = $this->db->prepare($sql); $s->execute([$uid]); return $s->fetchAll(PDO::FETCH_ASSOC); }
        catch (PDOException $e) { if (in_array($e->getCode(), ['42S02', '42S22'], true)) { return []; } throw $e; }   // a module not installed
    }

    public function data(int $uid): array
    {
        $assessments = array_map(static function ($a) {
            $p = json_decode((string) $a['profil'], true) ?: [];
            $dims = [];
            foreach ($p['dimensions'] ?? [] as $d => $v) { if ($d !== 'motivation' && isset($v['pct'])) { $dims[$d] = (float) $v['pct']; } }
            return ['id' => (int) $a['id'], 'date' => substr($a['created_at'], 0, 10), 'mode' => $a['categorie'], 'pct' => (float) $a['pourcentage'],
                'niveau' => $a['niveau'], 'dims' => (object) $dims, 'themes' => array_values($p['talk']['themes'] ?? [])];
        }, $this->rows('SELECT id, categorie, pourcentage, niveau, profil, created_at FROM assessments WHERE user_id = ? ORDER BY created_at, id', $uid));
        $reason = [];
        foreach ($this->rows("SELECT step_id, reason FROM journey_events WHERE user_id = ? AND kind = 'let_go' ORDER BY id", $uid) as $r) { $reason[$r['step_id']] = $r['reason']; }
        $steps = array_map(static fn($s) => ['theme' => $s['theme'], 'status' => $s['status'], 'size' => $s['size'], 'created' => substr($s['created_at'], 0, 10),
            'done' => $s['done_at'] ? substr($s['done_at'], 0, 10) : null, 'reason' => $reason[$s['id']] ?? ''],
            $this->rows('SELECT * FROM journey_steps WHERE user_id = ? ORDER BY id DESC LIMIT 1000', $uid));
        return ['today' => date('Y-m-d'), 'assessments' => array_slice($assessments, -200), 'steps' => $steps,
            'marks' => $this->rows('SELECT day, kind FROM journey_marks WHERE user_id = ? ORDER BY day DESC LIMIT 5000', $uid),
            'moods' => array_map(static fn($m) => ['day' => $m['day'], 'mood' => (int) $m['mood']], $this->rows('SELECT day, mood FROM mood_checkins WHERE user_id = ? ORDER BY day DESC LIMIT 1000', $uid))];
    }

    public function analyse(int $uid): array
    {
        $data = $this->data($uid);
        return ['data' => $data, 'result' => LocalAiClient::post('/analysis', $data, 3.0)];
    }
}
