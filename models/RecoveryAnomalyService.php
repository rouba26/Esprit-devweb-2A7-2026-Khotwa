<?php
declare(strict_types=1);

/**
 * Recovery Journey Extension · Behavioral Anomaly Detection (read-only).
 * Uses z-score / MAD deviation, adherence gap ratios, and regression trend checks
 * to surface early, compassionate signals on a user's real recovery data.
 */
class RecoveryAnomalyService
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnexion();
    }

    private function safeAll(string $sql, array $params): array
    {
        try {
            $st = $this->db->prepare($sql);
            $st->execute($params);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            if (in_array($e->getCode(), ['42S02', '42S22'], true)) {
                return [];
            }
            throw $e;
        }
    }

    /**
     * @return array{signals: array<int, array<string, mixed>>, baseline: array<string, mixed>, status: string}
     */
    public function detect(int $uid): array
    {
        $signals = [];

        // 1. Mood drop anomaly (last 7 days vs 60-day personal baseline via z-score)
        $moodRows = $this->safeAll(
            'SELECT date_saisie AS day, humeur AS mood FROM progress p
             JOIN goals g ON g.id = p.goal_id
             WHERE g.user_id = ? AND p.date_saisie >= DATE_SUB(CURDATE(), INTERVAL 60 DAY)
             UNION ALL
             SELECT day, mood FROM mood_checkins
             WHERE user_id = ? AND day >= DATE_SUB(CURDATE(), INTERVAL 60 DAY)
             ORDER BY day ASC',
            [$uid, $uid]
        );
        $cutoff7 = date('Y-m-d', strtotime('-7 days'));
        $baselineMoods = [];
        $recentMoods = [];
        foreach ($moodRows as $r) {
            $m = (float) $r['mood'];
            if ((string) $r['day'] >= $cutoff7) {
                $recentMoods[] = $m;
            } else {
                $baselineMoods[] = $m;
            }
        }
        $baseMean = $baselineMoods ? array_sum($baselineMoods) / count($baselineMoods) : null;
        $recentMean = $recentMoods ? array_sum($recentMoods) / count($recentMoods) : null;
        $moodZ = null;
        if ($baseMean !== null && $recentMean !== null && count($baselineMoods) >= 3) {
            $var = 0.0;
            foreach ($baselineMoods as $v) {
                $var += ($v - $baseMean) ** 2;
            }
            $std = max(0.35, sqrt($var / count($baselineMoods)));
            $moodZ = round(($recentMean - $baseMean) / $std, 2);
            if ($moodZ <= -1.2) {
                $signals[] = [
                    'type'     => 'mood_drop',
                    'severity' => $moodZ <= -2.0 ? 'high' : 'watch',
                    'title'    => 'Noticeable mood dip',
                    'metric'   => "z = {$moodZ} (7d avg " . round($recentMean, 1) . ' vs baseline ' . round($baseMean, 1) . '/5)',
                    'message'  => 'Your mood this week is lower than your usual baseline. A smaller step or reaching out to someone can help.',
                    'action'   => ['label' => 'Open Calm Corner', 'href' => 'index.php?action=support_calm'],
                ];
            } elseif ($moodZ >= 1.2) {
                $signals[] = [
                    'type'     => 'mood_lift',
                    'severity' => 'positive',
                    'title'    => 'Positive mood shift',
                    'metric'   => "z = +{$moodZ} (7d avg " . round($recentMean, 1) . ' vs baseline ' . round($baseMean, 1) . '/5)',
                    'message'  => 'Your recent check-ins are noticeably brighter than your usual baseline. Take a moment to notice what helped.',
                    'action'   => ['label' => 'View Goals', 'href' => 'index.php?action=m3_index#my-goals-progress'],
                ];
            }
        }

        // 2. Adherence gap / silence detection
        $daysRows = $this->safeAll(
            'SELECT DISTINCT day FROM (
                SELECT p.date_saisie AS day FROM progress p JOIN goals g ON g.id = p.goal_id WHERE g.user_id = ?
                UNION ALL
                SELECT day FROM journey_marks WHERE user_id = ? AND kind = "done"
             ) t ORDER BY day ASC',
            [$uid, $uid]
        );
        $gapDays = null;
        $medianInterval = null;
        if ($daysRows) {
            $dates = array_column($daysRows, 'day');
            $last = end($dates);
            $gapDays = (int) (new DateTimeImmutable((string) $last))->diff(new DateTimeImmutable(date('Y-m-d')))->days;
            if (count($dates) >= 3) {
                $intervals = [];
                for ($i = 1; $i < count($dates); $i++) {
                    $intervals[] = (int) (new DateTimeImmutable((string) $dates[$i - 1]))->diff(new DateTimeImmutable((string) $dates[$i]))->days;
                }
                sort($intervals);
                $medianInterval = (float) $intervals[intdiv(count($intervals), 2)];
                $threshold = max(4.0, $medianInterval * 2.2);
                if ($gapDays >= $threshold) {
                    $signals[] = [
                        'type'     => 'adherence_gap',
                        'severity' => $gapDays >= $threshold * 1.6 ? 'high' : 'watch',
                        'title'    => 'Longer pause than usual',
                        'metric'   => "{$gapDays} days since last entry (usual pace: every " . round($medianInterval, 1) . 'd)',
                        'message'  => 'A pause does not erase what you built. Logging even one small note today resets your rhythm gently.',
                        'action'   => ['label' => 'Log today’s progress', 'href' => 'index.php?action=m3_index#my-goals-progress'],
                    ];
                }
            }
        }

        // 3. Goal regression detection (latest value moving away from target compared to previous entry)
        $goals = $this->safeAll(
            'SELECT id, titre, valeur_depart, valeur_cible, unite, statut FROM goals WHERE user_id = ? AND statut IN ("en_cours","atteint")',
            [$uid]
        );
        foreach ($goals as $g) {
            $lastTwo = $this->safeAll(
                'SELECT date_saisie, valeur FROM progress WHERE goal_id = ? ORDER BY date_saisie DESC, id DESC LIMIT 2',
                [(int) $g['id']]
            );
            if (count($lastTwo) < 2) {
                continue;
            }
            $latest = (float) $lastTwo[0]['valeur'];
            $prev = (float) $lastTwo[1]['valeur'];
            $start = (float) $g['valeur_depart'];
            $target = (float) $g['valeur_cible'];
            $reducing = $target < $start;
            $delta = $latest - $prev;
            $regressed = $reducing ? ($delta > 0) : ($delta < 0);
            if ($regressed && abs($delta) >= 0.01) {
                $pctShift = abs($target - $start) >= 0.0001
                    ? round((abs($delta) / abs($target - $start)) * 100, 1)
                    : 0.0;
                $signals[] = [
                    'type'     => 'goal_regression',
                    'severity' => $pctShift >= 25 ? 'high' : 'watch',
                    'title'    => 'Step back on “' . $g['titre'] . '”',
                    'metric'   => round($prev, 2) . ' → ' . round($latest, 2) . ' ' . $g['unite'] . ($pctShift > 0 ? " (-{$pctShift}%)" : ''),
                    'message'  => 'Progress moves in both directions. Adjust the next step smaller instead of giving up.',
                    'action'   => ['label' => 'Open this goal island', 'href' => 'index.php?action=m3_index&goal=' . (int) $g['id'] . '#world'],
                ];
            }
        }

        // 4. Hard-day cluster detection (3+ hard days inside last 7 days)
        $hardRecent = $this->safeAll(
            'SELECT COUNT(*) AS n FROM journey_marks WHERE user_id = ? AND kind = "hard" AND day >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)',
            [$uid]
        );
        $hard7 = (int) ($hardRecent[0]['n'] ?? 0);
        if ($hard7 >= 3) {
            $signals[] = [
                'type'     => 'hard_cluster',
                'severity' => $hard7 >= 5 ? 'high' : 'watch',
                'title'    => 'Heavy week detected',
                'metric'   => "{$hard7} hard days noted in the last 7 days",
                'message'  => 'You have carried a lot this week. Consider resting one goal or talking with someone you trust.',
                'action'   => ['label' => 'Browse Support Circles', 'href' => 'index.php?action=support_groups'],
            ];
        }

        $hasHigh = (bool) array_filter($signals, static fn($s) => $s['severity'] === 'high');
        $hasWatch = (bool) array_filter($signals, static fn($s) => $s['severity'] === 'watch');
        $status = $hasHigh ? 'attention' : ($hasWatch ? 'watch' : 'steady');

        return [
            'status'   => $status,
            'signals'  => $signals,
            'baseline' => [
                'mood_mean'       => $baseMean !== null ? round($baseMean, 2) : null,
                'recent_mood'     => $recentMean !== null ? round($recentMean, 2) : null,
                'mood_z'          => $moodZ,
                'days_since_last' => $gapDays,
                'median_interval' => $medianInterval !== null ? round($medianInterval, 1) : null,
                'hard_days_7d'    => $hard7,
            ],
        ];
    }
}
