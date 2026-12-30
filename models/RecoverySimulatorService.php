<?php
declare(strict_types=1);

/**
 * Recovery Journey Extension · Intelligent Monte Carlo Scenario Simulator (read-only).
 * Projects a goal's likely progress curve (P10 / P50 / P90) over 30/60/90 days
 * using stochastic daily steps, slip probability, and resilience recovery.
 */
class RecoverySimulatorService
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnexion();
    }

    public function getUserGoals(int $uid): array
    {
        try {
            $st = $this->db->prepare(
                'SELECT g.*,
                    (SELECT p.valeur FROM progress p WHERE p.goal_id = g.id ORDER BY p.date_saisie DESC, p.id DESC LIMIT 1) AS latest_value
                 FROM goals g WHERE g.user_id = ? ORDER BY (g.statut = "en_cours") DESC, g.id DESC'
            );
            $st->execute([$uid]);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException) {
            return [];
        }
    }

    /**
     * Runs a Monte Carlo simulation for a specific user-owned goal.
     *
     * @param array<string, mixed> $params horizon (14..180), daily_rate (0..10), slip_prob (0..0.6), boost (0.5..2.0)
     * @return array<string, mixed>
     */
    public function simulate(int $uid, int $goalId, array $params = []): array
    {
        $st = $this->db->prepare(
            'SELECT g.*,
                (SELECT p.valeur FROM progress p WHERE p.goal_id = g.id ORDER BY p.date_saisie DESC, p.id DESC LIMIT 1) AS latest_value
             FROM goals g WHERE g.id = ? AND g.user_id = ? LIMIT 1'
        );
        $st->execute([$goalId, $uid]);
        $goal = $st->fetch(PDO::FETCH_ASSOC);
        if (!$goal) {
            return ['ok' => false, 'error' => 'Goal not found.'];
        }

        $horizon = max(14, min(180, (int) ($params['horizon'] ?? 30)));
        $slipProb = max(0.0, min(0.6, (float) ($params['slip_prob'] ?? 0.14)));
        $boost = max(0.5, min(2.0, (float) ($params['boost'] ?? 1.0)));

        $start = (float) $goal['valeur_depart'];
        $target = (float) $goal['valeur_cible'];
        $current = $goal['latest_value'] !== null ? (float) $goal['latest_value'] : $start;
        $range = abs($target - $start);
        $reducing = $target < $start;

        // Estimate natural daily pace from real historical progress entries if available
        $hist = $this->db->prepare(
            'SELECT date_saisie, valeur FROM progress WHERE goal_id = ? ORDER BY date_saisie ASC, id ASC'
        );
        $hist->execute([$goalId]);
        $rows = $hist->fetchAll(PDO::FETCH_ASSOC);

        if (isset($params['daily_rate']) && is_numeric($params['daily_rate']) && (float) $params['daily_rate'] > 0) {
            $baseRate = max(0.01, min(10.0, (float) $params['daily_rate']));
        } elseif (count($rows) >= 2) {
            $first = $rows[0];
            $last = end($rows);
            $spanDays = max(1, (int) (new DateTimeImmutable((string) $first['date_saisie']))->diff(new DateTimeImmutable((string) $last['date_saisie']))->days);
            $moved = $reducing
                ? ((float) $first['valeur'] - (float) $last['valeur'])
                : ((float) $last['valeur'] - (float) $first['valeur']);
            $baseRate = max(0.02, $range > 0 ? abs($moved) / $spanDays : 0.1);
        } else {
            $baseRate = $range > 0 ? max(0.05, $range / 30.0) : 0.1;
        }
        $effectiveRate = $baseRate * $boost;

        // Deterministic PRNG seeded by goalId + params so repeated views are stable
        $runs = 250;
        mt_srand(abs(crc32($goalId . ':' . $horizon . ':' . round($slipProb, 2) . ':' . round($boost, 2) . ':' . round($effectiveRate, 3))));
        $pathsPct = array_fill(0, $horizon + 1, []);
        $hitCount = 0;
        $hitDays = [];

        $toPct = static function (float $val) use ($start, $target, $range): float {
            if ($range < 0.0001) {
                return 0.0;
            }
            return max(0.0, min(100.0, (($val - $start) / ($target - $start)) * 100.0));
        };

        for ($r = 0; $r < $runs; $r++) {
            $v = $current;
            $hit = false;
            $pathsPct[0][] = $toPct($v);
            for ($d = 1; $d <= $horizon; $d++) {
                $u = mt_rand() / mt_getrandmax();
                if ($u < $slipProb) {
                    // Temporary slip: moves backward by 0.6x–1.4x daily step
                    $mag = $effectiveRate * (0.6 + (mt_rand() / mt_getrandmax()) * 0.8);
                    $v = $reducing ? ($v + $mag) : max(0.0, $v - $mag);
                } else {
                    // Forward step with natural daily variance
                    $mag = $effectiveRate * (0.55 + (mt_rand() / mt_getrandmax()) * 0.9);
                    $v = $reducing ? max(0.0, $v - $mag) : ($v + $mag);
                }
                // Clamp within plausible domain around start/target
                $pct = $toPct($v);
                $pathsPct[$d][] = $pct;
                if (!$hit && $pct >= 99.5) {
                    $hit = true;
                    $hitDays[] = $d;
                }
            }
            if ($hit) {
                $hitCount++;
            }
        }

        // Compute P10 / P50 / P90 bands (sample up to ~31 evenly spaced points for crisp charting)
        $stride = max(1, (int) ceil($horizon / 30));
        $series = [];
        for ($d = 0; $d <= $horizon; $d += $stride) {
            $col = $pathsPct[$d];
            sort($col);
            $series[] = [
                'day' => $d,
                'p10' => round($col[(int) floor(($runs - 1) * 0.10)], 1),
                'p50' => round($col[(int) floor(($runs - 1) * 0.50)], 1),
                'p90' => round($col[(int) floor(($runs - 1) * 0.90)], 1),
            ];
        }
        if (end($series)['day'] !== $horizon) {
            $col = $pathsPct[$horizon];
            sort($col);
            $series[] = [
                'day' => $horizon,
                'p10' => round($col[(int) floor(($runs - 1) * 0.10)], 1),
                'p50' => round($col[(int) floor(($runs - 1) * 0.50)], 1),
                'p90' => round($col[(int) floor(($runs - 1) * 0.90)], 1),
            ];
        }

        sort($hitDays);
        $medianHitDay = $hitDays ? $hitDays[intdiv(count($hitDays), 2)] : null;
        $lastPoint = end($series);

        return [
            'ok'             => true,
            'goal'           => [
                'id'      => (int) $goal['id'],
                'title'   => (string) $goal['titre'],
                'unit'    => (string) $goal['unite'],
                'start'   => $start,
                'target'  => $target,
                'current' => $current,
                'pct'     => round($toPct($current), 1),
            ],
            'params'         => [
                'horizon'    => $horizon,
                'daily_rate' => round($baseRate, 3),
                'slip_prob'  => round($slipProb, 2),
                'boost'      => round($boost, 2),
                'runs'       => $runs,
            ],
            'summary'        => [
                'success_prob'   => round(($hitCount / $runs) * 100, 1),
                'median_hit_day' => $medianHitDay,
                'end_p10'        => $lastPoint['p10'],
                'end_p50'        => $lastPoint['p50'],
                'end_p90'        => $lastPoint['p90'],
            ],
            'series'         => $series,
        ];
    }
}
