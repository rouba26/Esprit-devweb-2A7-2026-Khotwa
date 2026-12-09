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
                'explication' => 'C\'est ta première évaluation de ce type : il n\'y a pas encore d\'évolution à comparer.',
                'action' => 'Refais une évaluation dans quelques semaines pour suivre ton évolution.',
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
            $why[] = 'ton score a augmenté ' . $rises . ' fois de suite (+' . self::fmt($cumul) . ' points au total)';
        }

        // 2) the score went up a lot since last time
        if ($delta >= $cfg['ew_hausse_brutale']) {
            $codes[] = 'hausse_brutale';
            $why[] = 'ton score a augmenté de ' . self::fmt($delta) . ' points depuis la dernière évaluation';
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
                    $why[] = 'la catégorie « ' . $name . ' » a augmenté de ' . self::fmt($data['pct'] - $before) . ' points';
                }
            }
        }

        // 4) the level is higher than last time
        if (self::levelRank($cur['niveau']) > self::levelRank($prev['niveau'])) {
            $codes[] = 'niveau_superieur';
            $why[] = 'ton niveau d\'orientation est passé de « ' . SO_NIVEAUX[$prev['niveau']] . ' » à « ' . SO_NIVEAUX[$cur['niveau']] . ' »';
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
                    $why[] = 'la dimension « ' . $name . ' » reste élevée sur tes 3 dernières évaluations';
                }
            }
        }

        // 6) many answers went up
        if ($answerChanges >= 3) {
            $codes[] = 'reponses_en_hausse';
            $why[] = $answerChanges . ' de tes réponses ont nettement augmenté par rapport à la fois précédente';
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
            $note = ' Tu as fait ' . $recent . ' évaluations en moins de ' . (int) $cfg['ew_frequence_jours'] . ' jours : les écarts peuvent aussi refléter l\'humeur du moment.';
        }

        // Final result
        if (count($codes) > 0) {
            return [
                'type' => 'preoccupant',
                'niveau' => 'attention',
                'codes' => $codes,
                'explication' => 'Ce signal apparaît parce que ' . implode(' ; ', $why) . '. Ce n\'est pas une prédiction, seulement une invitation à faire le point.' . $note,
                'action' => 'Prends un moment pour relire tes recommandations, et si tu le souhaites, parles-en à une personne de confiance ou à un professionnel.',
            ];
        }

        if ($delta <= -$cfg['ew_amelioration']) {
            return [
                'type' => 'amelioration',
                'niveau' => 'info',
                'codes' => ['baisse'],
                'explication' => 'Ton score a baissé de ' . self::fmt(-$delta) . ' points depuis ta dernière évaluation. Bravo pour le chemin parcouru !' . $note,
                'action' => 'Note ce qui t\'a aidé·e pour pouvoir le refaire.',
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
            'explication' => 'Ton score est stable (' . $sign . self::fmt($delta) . ' points) par rapport à ta dernière évaluation.' . $note,
            'action' => 'Continue à ton rythme et refais une évaluation dans quelques semaines.',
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
            $signal['explication'] = 'La situation déjà signalée récemment se poursuit. ' . $signal['explication'];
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
        return rtrim(rtrim(number_format($v, 1, ',', ''), '0'), ',');
    }
}
