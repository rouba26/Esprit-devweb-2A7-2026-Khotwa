<?php
declare(strict_types=1);

// Compares an assessment with the previous ones and gives a signal
// (preoccupant, amelioration, stabilite or donnees_insuffisantes)
class EarlyWarningEngine
{
    private const LEVEL_RANK = ['faible' => 0, 'modere' => 1, 'eleve' => 2];
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // The previous assessments of the same type (oldest first)
    public function previous(int $userId, int $assessmentId, string $categorie, int $limit = 5): array
    {
        $stmt = $this->db->prepare('SELECT id, pourcentage, niveau, profil, created_at FROM assessments
                                    WHERE user_id = :u AND categorie = :c AND id < :id ORDER BY id DESC LIMIT :l');
        $stmt->bindValue('u', $userId, PDO::PARAM_INT);
        $stmt->bindValue('c', $categorie);
        $stmt->bindValue('id', $assessmentId, PDO::PARAM_INT);
        $stmt->bindValue('l', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = array_reverse($stmt->fetchAll());
        foreach ($rows as $key => $row) {
            $profil = json_decode((string) $row['profil'], true);
            if (!$profil) {
                $profil = [];
            }
            $rows[$key]['profil'] = $profil;
        }
        return $rows;
    }

    // Level as a number (faible = 0, modere = 1, eleve = 2)
    private static function levelRank($niveau): int
    {
        if (isset(self::LEVEL_RANK[$niveau])) {
            return self::LEVEL_RANK[$niveau];
        }
        return 0;
    }

    // $series = the assessments, the last one is the current assessment
    public static function analyze(array $series, int $answerChanges = 0, ?array $cfg = null): array
    {
        if ($cfg === null) {
            $cfg = OrientationConfig::all();
        }

        if (count($series) < 2) {
            return [
                'type' => 'donnees_insuffisantes',
                'niveau' => 'info',
                'codes' => [],
                'explication' => 'This is your first assessment of this type: there is no change to compare yet.',
                'action' => 'Take another assessment in a few weeks to follow your progress.',
            ];
        }

        $cur = $series[count($series) - 1];
        $prev = $series[count($series) - 2];
        $delta = round((float) $cur['pourcentage'] - (float) $prev['pourcentage'], 1);

        $codes = [];  // codes of the problems found
        $why = [];    // explanations of the problems found

        // 1) the score went up several times in a row
        $rises = 0;
        $cumul = 0.0;
        for ($i = count($series) - 1; $i > 0; $i--) {
            $difference = (float) $series[$i]['pourcentage'] - (float) $series[$i - 1]['pourcentage'];
            if ($difference > 0) {
                $rises++;
                $cumul = $cumul + $difference;
            } else {
                break;
            }
        }
        if ($rises >= $cfg['ew_hausses_consecutives'] && $cumul >= $cfg['ew_hausse_cumulee']) {
            $codes[] = 'hausses_repetees';
            $why[] = 'your score went up ' . $rises . ' times in a row (+' . self::fmt($cumul) . ' points in total)';
        }

        // 2) the score went up a lot since last time
        if ($delta >= $cfg['ew_hausse_brutale']) {
            $codes[] = 'hausse_brutale';
            $why[] = 'your score went up by ' . self::fmt($delta) . ' points since the last assessment';
        }

        // 3) one category went up a lot
        if (isset($cur['profil']['categories'])) {
            foreach ($cur['profil']['categories'] as $category => $data) {
                if (!isset($prev['profil']['categories'][$category]['pct'])) {
                    continue;
                }
                $before = $prev['profil']['categories'][$category]['pct'];
                if ($data['pct'] - $before >= $cfg['ew_hausse_categorie']) {
                    $name = $category;
                    if (isset(SO_CATEGORIES[$category])) {
                        $name = SO_CATEGORIES[$category];
                    }
                    $codes[] = 'hausse_' . $category;
                    $why[] = 'the “' . $name . '” category went up by ' . self::fmt($data['pct'] - $before) . ' points';
                }
            }
        }

        // 4) the level is higher than last time
        if (self::levelRank($cur['niveau']) > self::levelRank($prev['niveau'])) {
            $codes[] = 'niveau_superieur';
            $why[] = 'your orientation level went from “' . SO_NIVEAUX[$prev['niveau']] . '” to “' . SO_NIVEAUX[$cur['niveau']] . '”';
        }

        // 5) one dimension stays high in the last 3 assessments
        if (count($series) >= 3 && isset($cur['profil']['dimensions'])) {
            $last3 = array_slice($series, -3);
            foreach ($cur['profil']['dimensions'] as $dimension => $data) {
                $stillHigh = true;
                foreach ($last3 as $assessment) {
                    $pct = 0;
                    if (isset($assessment['profil']['dimensions'][$dimension]['pct'])) {
                        $pct = $assessment['profil']['dimensions'][$dimension]['pct'];
                    }
                    if ($pct < $cfg['ew_dimension_persistante']) {
                        $stillHigh = false;
                        break;
                    }
                }
                if ($stillHigh) {
                    $name = $dimension;
                    if (isset(SO_DIMENSIONS[$dimension])) {
                        $name = SO_DIMENSIONS[$dimension];
                    }
                    $codes[] = 'persistant_' . $dimension;
                    $why[] = 'the “' . $name . '” dimension stays high across your last 3 assessments';
                }
            }
        }

        // 6) many answers went up
        if ($answerChanges >= 3) {
            $codes[] = 'reponses_en_hausse';
            $why[] = $answerChanges . ' of your answers went up clearly compared with last time';
        }

        // Note if the user did many assessments in a short time
        $note = '';
        $limitDate = strtotime((string) $cur['created_at']) - $cfg['ew_frequence_jours'] * 86400;
        $recent = 0;
        foreach ($series as $assessment) {
            if (strtotime((string) $assessment['created_at']) >= $limitDate) {
                $recent++;
            }
        }
        if ($recent >= 3) {
            $note = ' You took ' . $recent . ' assessments in less than ' . (int) $cfg['ew_frequence_jours'] . ' days: the differences may also reflect your mood at the time.';
        }

        // Final result
        if (count($codes) > 0) {
            return [
                'type' => 'preoccupant',
                'niveau' => 'attention',
                'codes' => $codes,
                'explication' => 'This signal appears because ' . implode('; ', $why) . '. It is not a prediction, only an invitation to take stock.' . $note,
                'action' => 'Take a moment to reread your recommendations and, if you like, talk about it with someone you trust or a professional.',
            ];
        }

        if ($delta <= -$cfg['ew_amelioration']) {
            return [
                'type' => 'amelioration',
                'niveau' => 'info',
                'codes' => ['baisse'],
                'explication' => 'Your score went down by ' . self::fmt(-$delta) . ' points since your last assessment. Well done on how far you have come!' . $note,
                'action' => 'Write down what helped you so you can do it again.',
            ];
        }

        $sign = '';
        if ($delta >= 0) {
            $sign = '+';
        }
        return [
            'type' => 'stabilite',
            'niveau' => 'info',
            'codes' => ['stable'],
            'explication' => 'Your score is stable (' . $sign . self::fmt($delta) . ' points) compared with your last assessment.' . $note,
            'action' => 'Keep going at your own pace and take another assessment in a few weeks.',
        ];
    }

    // Calculates the signal of a new assessment and saves it
    public function run(int $userId, int $assessmentId, array $current, string $categorie): array
    {
        $prev = $this->previous($userId, $assessmentId, $categorie);

        $changes = 0;
        if (count($prev) > 0) {
            $lastPrevious = $prev[count($prev) - 1];
            $changes = $this->answerIncreases((int) $lastPrevious['id'], $assessmentId);
        }

        $series = $prev;
        $series[] = $current;
        $signal = self::analyze($series, $changes);

        // same problem already signaled recently: don't alert again
        if ($signal['type'] === 'preoccupant' && $this->isRepeat($userId, $signal['codes'])) {
            $signal['type'] = 'stabilite';
            $signal['niveau'] = 'info';
            $signal['explication'] = 'The situation flagged recently is continuing. ' . $signal['explication'];
            $signal['codes'][] = 'deja_signale';
        }

        $stmt = $this->db->prepare('INSERT IGNORE INTO orientation_signals (user_id, assessment_id, type_signal, niveau, codes, explication, action_proposee)
                                    VALUES (:u, :a, :t, :n, :c, :e, :ac)');
        $stmt->execute([
            'u' => $userId,
            'a' => $assessmentId,
            't' => $signal['type'],
            'n' => $signal['niveau'],
            'c' => mb_substr(implode(',', $signal['codes']), 0, 255),
            'e' => $signal['explication'],
            'ac' => $signal['action'],
        ]);
        return $signal;
    }

    // Number of answers that went up by 2 or more since the previous assessment
    private function answerIncreases(int $prevId, int $curId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM assessment_answers a JOIN assessment_answers b ON b.question_id = a.question_id
                                    WHERE a.assessment_id = :p AND b.assessment_id = :c AND b.coefficient > 0 AND b.valeur - a.valeur >= 2');
        $stmt->execute(['p' => $prevId, 'c' => $curId]);
        return (int) $stmt->fetchColumn();
    }

    // Was the same signal already given in the last days?
    private function isRepeat(int $userId, array $codes): bool
    {
        $days = (int) OrientationConfig::get('ew_cooldown_jours');
        $stmt = $this->db->prepare("SELECT codes FROM orientation_signals WHERE user_id = :u AND type_signal = 'preoccupant'
                                    AND created_at >= NOW() - INTERVAL :d DAY ORDER BY id DESC LIMIT 1");
        $stmt->bindValue('u', $userId, PDO::PARAM_INT);
        $stmt->bindValue('d', $days, PDO::PARAM_INT);
        $stmt->execute();

        $last = $stmt->fetchColumn();
        if ($last === false) {
            return false;
        }

        // compare the two lists of codes (order does not matter)
        $previousCodes = [];
        foreach (explode(',', (string) $last) as $code) {
            if ($code) {
                $previousCodes[] = $code;
            }
        }
        sort($previousCodes);
        sort($codes);
        return $previousCodes === $codes;
    }

    // Number with 1 decimal, without useless zeros
    private static function fmt(float $v): string
    {
        return rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
    }
}
