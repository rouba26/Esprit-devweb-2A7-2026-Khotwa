<?php
declare(strict_types=1);

// Calculates the scores of an assessment
class ScoringEngine
{
    // $items = list of answers (valeur, valeur_max, coefficient, categorie, dimension)
    public static function compute(array $items): array
    {
        $score = 0.0;
        $max = 0.0;
        $categories = [];
        $dimensions = [];

        foreach ($items as $item) {
            $coef = (float) $item['coefficient'];

            // questions with coefficient 0 are not counted
            if ($coef <= 0) {
                continue;
            }

            $points = (int) $item['valeur'] * $coef;
            $pointsMax = (int) $item['valeur_max'] * $coef;

            $score = $score + $points;
            $max = $max + $pointsMax;

            self::addPoints($categories, (string) $item['categorie'], $points, $pointsMax);
            self::addPoints($dimensions, (string) $item['dimension'], $points, $pointsMax);
        }

        // percentage of each category
        foreach ($categories as $key => $category) {
            $categories[$key]['pct'] = self::percent($category['score'], $category['max']);
        }

        // percentage of each dimension
        foreach ($dimensions as $key => $dimension) {
            $dimensions[$key]['pct'] = self::percent($dimension['score'], $dimension['max']);
        }

        return [
            'score' => round($score, 2),
            'score_max' => round($max, 2),
            'pct' => self::percent($score, $max),
            'categories' => $categories,
            'dimensions' => $dimensions,
        ];
    }

    // Percentage rounded to 2 decimals (0 if max is 0)
    private static function percent(float $score, float $max): float
    {
        if ($max > 0) {
            return round($score / $max * 100, 2);
        }
        return 0.0;
    }

    // Add points to a category or a dimension
    private static function addPoints(array &$list, string $key, float $points, float $max): void
    {
        if (!isset($list[$key])) {
            $list[$key] = ['score' => 0.0, 'max' => 0.0, 'n' => 0];
        }
        $list[$key]['score'] = $list[$key]['score'] + $points;
        $list[$key]['max'] = $list[$key]['max'] + $max;
        $list[$key]['n'] = $list[$key]['n'] + 1;
    }

    // Level from the percentage: faible, modere or eleve
    public static function level(float $pct, ?float $seuilModere = null, ?float $seuilEleve = null): string
    {
        if ($seuilModere === null) {
            $seuilModere = (float) OrientationConfig::get('seuil_modere');
        }
        if ($seuilEleve === null) {
            $seuilEleve = (float) OrientationConfig::get('seuil_eleve');
        }

        if ($pct >= $seuilEleve) {
            return 'eleve';
        }
        if ($pct >= $seuilModere) {
            return 'modere';
        }
        return 'faible';
    }

    // Text shown to the user for each level
    public static function orientationText(string $niveau): string
    {
        if ($niveau == 'faible') {
            return 'Ton résultat suggère une situation plutôt maîtrisée. Garder un œil sur tes habitudes reste une bonne idée.';
        }
        if ($niveau == 'modere') {
            return 'Ton résultat suggère que certaines habitudes méritent ton attention. Un accompagnement progressif peut t\'aider.';
        }
        if ($niveau == 'eleve') {
            return 'Ton résultat suggère que tu pourrais avoir besoin de soutien. En parler avec un professionnel peut vraiment aider.';
        }
        return '';
    }
}
