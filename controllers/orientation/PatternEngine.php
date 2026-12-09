<?php
declare(strict_types=1);

// Finds behavioral patterns (tendances) in the answers of an assessment
class PatternEngine
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // All active patterns, with their rules decoded from JSON
    public function activePatterns(): array
    {
        $rows = $this->db->query('SELECT * FROM behavioral_patterns WHERE actif = 1 ORDER BY id')->fetchAll();

        foreach ($rows as $key => $row) {
            $rules = json_decode((string) $row['regles'], true);
            if (!$rules) {
                $rules = [];
            }
            $rows[$key]['regles'] = $rules;
        }
        return $rows;
    }

    // Returns the patterns found, the best match first
    public function detect(array $profile, array $answers, array $categories): array
    {
        $found = [];

        foreach ($this->activePatterns() as $pattern) {
            // pattern for another category: skip it
            if ($pattern['categorie'] !== null && !in_array($pattern['categorie'], $categories, true)) {
                continue;
            }

            $result = self::evaluate($pattern['regles'], $profile, $answers);

            if ($result['score'] >= (float) $pattern['seuil'] && $result['couverture'] >= 50 && $result['satisfaits'] > 0) {
                $found[] = [
                    'pattern' => $pattern,
                    'score' => $result['score'],
                    'criteres' => $result['criteres'],
                    'explication' => self::explain($pattern, $result),
                ];
            }
        }

        // sort: biggest score first
        usort($found, function ($a, $b) {
            if ($a['score'] == $b['score']) {
                return 0;
            }
            if ($a['score'] > $b['score']) {
                return -1;
            }
            return 1;
        });

        return $found;
    }

    // Checks the rules of one pattern against the answers
    public static function evaluate(array $regles, array $profile, array $answers): array
    {
        $total = 0.0;      // weight of all the rules
        $evaluable = 0.0;  // weight of the rules we could check
        $gained = 0.0;     // weight we gained
        $satisfaits = 0;   // number of rules fully satisfied
        $details = [];

        foreach ($regles as $rule) {
            $poids = 1;
            if (isset($rule['poids'])) {
                $poids = $rule['poids'];
            }
            $poids = max(0.0, (float) $poids);

            $min = 1;
            if (isset($rule['min'])) {
                $min = $rule['min'];
            }
            $min = max(0.01, (float) $min);

            $total = $total + $poids;

            $type = '';
            if (isset($rule['type'])) {
                $type = $rule['type'];
            }

            // find the observed value for this rule
            $observed = null;
            if ($type === 'dimension') {
                if (isset($profile['dimensions'][$rule['cle']]['pct'])) {
                    $observed = $profile['dimensions'][$rule['cle']]['pct'];
                }
            } elseif ($type === 'categorie') {
                if (isset($profile['categories'][$rule['cle']]['pct'])) {
                    $observed = $profile['categories'][$rule['cle']]['pct'];
                }
            } elseif ($type === 'question') {
                $questionId = (int) $rule['cle'];
                if (array_key_exists($questionId, $answers)) {
                    $observed = (float) $answers[$questionId];
                }
            }

            $detail = $rule;

            // no value: we cannot check this rule
            if ($observed === null) {
                $detail['observe'] = null;
                $detail['degre'] = null;
                $details[] = $detail;
                continue;
            }

            // degree between 0 and 1
            $degree = (float) $observed / $min;
            if ($degree < 0) {
                $degree = 0.0;
            }
            if ($degree > 1) {
                $degree = 1.0;
            }

            $evaluable = $evaluable + $poids;
            $gained = $gained + $poids * $degree;
            if ($degree >= 1.0) {
                $satisfaits++;
            }

            $detail['observe'] = round((float) $observed, 1);
            $detail['degre'] = round($degree, 2);
            $details[] = $detail;
        }

        $score = 0.0;
        if ($evaluable > 0) {
            $score = round($gained / $evaluable * 100, 1);
        }

        $couverture = 0.0;
        if ($total > 0) {
            $couverture = round($evaluable / $total * 100, 1);
        }

        return [
            'score' => $score,
            'couverture' => $couverture,
            'satisfaits' => $satisfaits,
            'criteres' => $details,
        ];
    }

    // Sentence that explains why the pattern was found
    private static function explain(array $pattern, array $result): string
    {
        $full = [];
        $partial = [];

        foreach ($result['criteres'] as $rule) {
            if ($rule['degre'] === null) {
                continue;
            }

            if (isset($rule['libelle'])) {
                $name = mb_strtolower((string) $rule['libelle']);
            } else {
                $name = mb_strtolower((string) $rule['cle']);
            }

            if ($rule['degre'] >= 1) {
                $full[] = $name;
            } elseif ($rule['degre'] >= 0.5) {
                $partial[] = $name;
            }
        }

        $text = 'Cette tendance ressort parce que tes réponses indiquent : ' . implode(', ', $full) . '.';
        if (count($partial) > 0) {
            $text = $text . ' Dans une moindre mesure : ' . implode(', ', $partial) . '.';
        }
        $text = $text . ' Il s\'agit d\'une tendance déclarée, pas d\'un diagnostic.';
        return $text;
    }
}
