<?php
declare(strict_types=1);

// Chooses the recommendation that fits the user best
class RecommendationEngine
{
    private const LEVEL_RANK = ['faible' => 0, 'modere' => 1, 'eleve' => 2];
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // $ctx = information about the assessment (user_id, niveau, categories, profile, patterns...)
    public function recommend(array $ctx): array
    {
        $history = $this->feedbackHistory((int) $ctx['user_id']);

        // give a score to every recommendation
        $scored = [];
        foreach ($this->catalog() as $reco) {
            $result = $this->score($reco, $ctx, $history);
            if ($result !== null) {
                $scored[] = $result;
            }
        }

        // best score first (same score: biggest priority first)
        usort($scored, function ($a, $b) {
            if ($a['score'] != $b['score']) {
                return $a['score'] > $b['score'] ? -1 : 1;
            }
            if ($a['reco']['priorite'] != $b['reco']['priorite']) {
                return $a['reco']['priorite'] > $b['reco']['priorite'] ? -1 : 1;
            }
            return 0;
        });

        // keep only 1 recommendation, with a maximum per type
        $howMany = 1;
        $maxPerType = (int) OrientationConfig::get('reco_max_par_type');
        $main = [];
        $perType = [];
        foreach ($scored as $item) {
            $type = $item['reco']['type'];
            if (!isset($perType[$type])) {
                $perType[$type] = 0;
            }
            if (count($main) < $howMany && $perType[$type] < $maxPerType) {
                $main[] = $item;
                $perType[$type] = $perType[$type] + 1;
            }
        }

        return ['principales' => $main, 'alternatives' => []];
    }

    // Save the proposed recommendations in the history
    public function persist(int $userId, int $assessmentId, array $result): void
    {
        $stmt = $this->db->prepare('INSERT INTO recommendation_history (user_id, assessment_id, recommendation_id, rang, est_alternative, score_pertinence, raisons)
                                    VALUES (:u, :a, :r, :rang, :alt, :s, :raisons)');
        $rang = 1;
        foreach ($result['principales'] as $item) {
            $stmt->execute([
                'u' => $userId,
                'a' => $assessmentId,
                'r' => $item['reco']['id'],
                'rang' => $rang,
                'alt' => 0,
                's' => $item['score'],
                'raisons' => json_encode($item['raisons'], JSON_UNESCAPED_UNICODE),
            ]);
            $rang++;
        }
    }

    // All active recommendations, with their links (dimension, pattern, motivation)
    private function catalog(): array
    {
        $rows = $this->db->query('SELECT * FROM recommendations WHERE actif = 1')->fetchAll();
        $links = $this->db->query('SELECT recommendation_id, cible_type, cible_code FROM recommendation_links')->fetchAll();

        $linksByReco = [];
        foreach ($links as $link) {
            $linksByReco[$link['recommendation_id']][$link['cible_type']][] = $link['cible_code'];
        }

        foreach ($rows as $key => $row) {
            if (isset($linksByReco[$row['id']])) {
                $rows[$key]['links'] = $linksByReco[$row['id']];
            } else {
                $rows[$key]['links'] = [];
            }
        }
        return $rows;
    }

    // What the user said about the recommendations before
    private function feedbackHistory(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT h.recommendation_id, h.feedback, r.type FROM recommendation_history h
                                    JOIN recommendations r ON r.id = h.recommendation_id WHERE h.user_id = :u ORDER BY h.id');
        $stmt->execute(['u' => $userId]);

        $history = ['last' => [], 'count' => [], 'types_refuses' => []];
        foreach ($stmt->fetchAll() as $row) {
            $id = (int) $row['recommendation_id'];

            // how many times it was proposed
            if (!isset($history['count'][$id])) {
                $history['count'][$id] = 0;
            }
            $history['count'][$id] = $history['count'][$id] + 1;

            // last feedback
            if ($row['feedback'] !== null) {
                $history['last'][$id] = $row['feedback'];
                if ($row['feedback'] === 'pas_pour_moi') {
                    $history['types_refuses'][$row['type']] = true;
                }
            }
        }
        return $history;
    }

    // Level as a number (faible = 0, modere = 1, eleve = 2)
    private static function levelRank($niveau): int
    {
        if (isset(self::LEVEL_RANK[$niveau])) {
            return self::LEVEL_RANK[$niveau];
        }
        return 0;
    }

    // Score of one recommendation (null = not for this user)
    private function score(array $reco, array $ctx, array $history): ?array
    {
        $id = (int) $reco['id'];

        $lastFeedback = null;
        if (isset($history['last'][$id])) {
            $lastFeedback = $history['last'][$id];
        }

        // level too low, other category, or refused by the user
        if (self::levelRank($reco['niveau_min']) > self::levelRank($ctx['niveau'])) {
            return null;
        }
        if ($reco['categorie'] !== null && !in_array($reco['categorie'], $ctx['categories'], true)) {
            return null;
        }
        if ($lastFeedback === 'pas_pour_moi') {
            return null;
        }

        $need = 0.0;
        $reasons = [];

        // linked to a category
        if ($reco['categorie'] !== null) {
            $pct = 0;
            if (isset($ctx['profile']['categories'][$reco['categorie']]['pct'])) {
                $pct = $ctx['profile']['categories'][$reco['categorie']]['pct'];
            }
            $pct = (float) $pct;
            $need = $need + $pct * 0.20;
            $reasons[] = 'Liée à la catégorie « ' . SO_CATEGORIES[$reco['categorie']] . ' » (' . self::fmt($pct) . ' %).';
        }

        // linked to dimensions
        if (isset($reco['links']['dimension'])) {
            foreach ($reco['links']['dimension'] as $dimension) {
                if (!isset($ctx['profile']['dimensions'][$dimension]['pct'])) {
                    continue;
                }
                $pct = $ctx['profile']['dimensions'][$dimension]['pct'];
                if ($pct >= 25) {
                    $name = $dimension;
                    if (isset(SO_DIMENSIONS[$dimension])) {
                        $name = SO_DIMENSIONS[$dimension];
                    }
                    $need = $need + $pct * 0.25;
                    $reasons[] = 'Tes réponses sur « ' . $name . ' » (' . self::fmt((float) $pct) . ' %).';
                }
            }
        }

        // linked to patterns
        if (isset($reco['links']['pattern'])) {
            foreach ($reco['links']['pattern'] as $pattern) {
                if (isset($ctx['patterns'][$pattern])) {
                    $need = $need + $ctx['patterns'][$pattern]['score'] * 0.30;
                    $reasons[] = 'Tendance identifiée : ' . $ctx['patterns'][$pattern]['nom'] . '.';
                }
            }
        }

        // linked to what the user wants (motivations)
        if (isset($reco['links']['motivation'])) {
            foreach ($reco['links']['motivation'] as $motivation) {
                if (in_array($motivation, $ctx['motivations'], true)) {
                    $name = $motivation;
                    if (isset(SO_MOTIVATIONS[$motivation])) {
                        $name = SO_MOTIVATIONS[$motivation];
                    }
                    $need = $need + 15;
                    $reasons[] = 'Correspond à ce que tu souhaites : ' . mb_strtolower($name) . '.';
                }
            }
        }

        // talk to a professional when the situation is worrying
        if ($reco['type'] === 'professionnel' && !empty($ctx['preoccupant'])) {
            $need = $need + 15;
            $reasons[] = 'Ton évolution récente invite à en parler avec quelqu\'un.';
        }
        if ($reco['type'] === 'professionnel' && $ctx['niveau'] === 'eleve') {
            $need = $need + 10;
            $reasons[] = 'Ton niveau d\'orientation est élevé.';
        }

        if ($need <= 0) {
            return null;
        }

        // final score with the priority and the user's feedback
        $score = $need + (int) $reco['priorite'] * 2;

        if ($lastFeedback === 'utile') {
            $score = $score + 5;
            $reasons[] = 'Tu l\'avais trouvée utile.';
        }
        if ($lastFeedback === 'deja_fait') {
            $score = $score - 15;
        }
        if (isset($history['types_refuses'][$reco['type']])) {
            $score = $score - 10;
        }

        // already proposed without feedback: a bit less score
        $count = 0;
        if (isset($history['count'][$id])) {
            $count = $history['count'][$id];
        }
        if ($lastFeedback === null && $count > 0) {
            $penalty = 4 * $count;
            if ($penalty > 12) {
                $penalty = 12;
            }
            $score = $score - $penalty;
        }

        return ['reco' => $reco, 'score' => round($score, 2), 'raisons' => $reasons];
    }

    // Number with 1 decimal, without useless zeros
    private static function fmt(float $v): string
    {
        return rtrim(rtrim(number_format($v, 1, ',', ''), '0'), ',');
    }
}
