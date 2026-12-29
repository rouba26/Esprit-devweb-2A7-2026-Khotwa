<?php
declare(strict_types=1);
require_once __DIR__ . '/IntelligenceModel.php';

/**
 * What the listener may know about the person, only with their agreement.
 * No name, e-mail, phone, id, nor any text they wrote elsewhere.
 */
final class CompanionProfile
{
    public static function of(PDO $db, int $uid): array
    {
        $data = (new IntelligenceModel($db))->data($uid);
        $out = [];
        $q = $db->prepare('SELECT profil, categorie, niveau, created_at FROM assessments WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 1');
        $q->execute([$uid]);
        if ($a = $q->fetch(PDO::FETCH_ASSOC)) {
            $p = json_decode((string) $a['profil'], true) ?: [];
            if (!empty($p['age'])) { $out['age'] = (int) $p['age']; }
            if (!empty($p['sexe'])) { $out['sex'] = (string) $p['sexe']; }
            $last = $data['assessments'] ? end($data['assessments']) : null;
            $dims = $last ? (array) $last['dims'] : [];
            arsort($dims);
            $out['last_assessment'] = ['date' => substr($a['created_at'], 0, 10), 'type' => $a['categorie'], 'indicative_level' => $a['niveau'],
                'most_present_subjects' => array_slice(array_keys(array_filter($dims, static fn($v) => $v >= 50)), 0, 3),
                'subjects_confirmed_by_the_person' => $last['themes'] ?? []];
        }
        $goals = array_values(array_filter($data['steps'], static fn($s) => in_array($s['status'], ['active', 'resting'], true)));
        if ($goals) { $out['current_goal_themes'] = array_values(array_unique(array_column($goals, 'theme'))); }
        $done = count(array_filter($data['steps'], static fn($s) => $s['status'] === 'done'));
        if ($done) { $out['goals_finished'] = $done; }
        if ($data['moods']) { $out['last_mood_1_very_hard_to_5_great'] = (int) $data['moods'][0]['mood']; }
        return $out;
    }
}
