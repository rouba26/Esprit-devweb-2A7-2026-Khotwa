<?php
declare(strict_types=1);
require_once __DIR__ . '/IntelligenceModel.php';

/**
 * Strictly scoped to ONE signed-in user ($uid).
 * Never queries or exposes any other patient's data.
 */
final class CompanionProfile
{
    public static function of(PDO $db, int $uid): array
    {
        if ($uid <= 0) { return []; }
        $data = (new IntelligenceModel($db))->data($uid);
        $out = [];
        try {
            $q = $db->prepare('SELECT id, profil, categorie, pourcentage, niveau, created_at FROM assessments WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 20');
            $q->execute([$uid]);
            $rows = $q->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            if (in_array($e->getCode(), ['42S02', '42S22'], true)) { $rows = []; } else { throw $e; }
        }

        if ($rows) {
            $first = $rows[0];
            $p0 = json_decode((string) $first['profil'], true) ?: [];
            if (!empty($p0['age'])) { $out['age'] = (int) $p0['age']; }
            if (!empty($p0['sexe'])) { $out['sex'] = (string) $p0['sexe']; }

            $all = [];
            foreach ($rows as $a) {
                $p = json_decode((string) $a['profil'], true) ?: [];
                $dims = [];
                foreach ($p['dimensions'] ?? [] as $d => $v) {
                    if ($d !== 'motivation' && isset($v['pct'])) {
                        $dims[$d] = (float) $v['pct'];
                    }
                }
                arsort($dims);
                $all[] = [
                    'date' => substr((string) $a['created_at'], 0, 10),
                    'type' => (string) $a['categorie'],
                    'score_pct' => (float) $a['pourcentage'],
                    'indicative_level' => (string) $a['niveau'],
                    'top_dimensions' => array_slice($dims, 0, 4, true),
                    'confirmed_themes' => array_values($p['talk']['themes'] ?? []),
                ];
            }
            $out['assessments_count'] = count($all);
            $out['last_assessment'] = $all[0];
            $out['all_assessments'] = $all;
        }

        $goals = array_values(array_filter($data['steps'], static fn($s) => in_array($s['status'], ['active', 'resting'], true)));
        if ($goals) { $out['current_goal_themes'] = array_values(array_unique(array_column($goals, 'theme'))); }
        $done = count(array_filter($data['steps'], static fn($s) => $s['status'] === 'done'));
        if ($done) { $out['goals_finished'] = $done; }
        if ($data['moods']) { $out['last_mood_1_very_hard_to_5_great'] = (int) $data['moods'][0]['mood']; }
        return $out;
    }
}
