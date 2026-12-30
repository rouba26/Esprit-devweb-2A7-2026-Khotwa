<?php
declare(strict_types=1);

/**
 * Recovery Journey Extension · Digital Twin Service (read-only).
 * Builds a live multi-dimensional state vector of a user's recovery trajectory
 * from existing tables without altering any existing schema or logic.
 */
class RecoveryTwinService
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
     * Computes the user's Digital Twin snapshot.
     *
     * @return array<string, mixed>
     */
    public function build(int $uid): array
    {
        $goals = $this->safeAll(
            'SELECT id, titre, type, categorie, valeur_depart, valeur_cible, unite, date_debut, date_cible, statut
             FROM goals WHERE user_id = ?',
            [$uid]
        );
        $progress = $this->safeAll(
            'SELECT p.goal_id, p.date_saisie, p.valeur, p.humeur, p.note
             FROM progress p JOIN goals g ON g.id = p.goal_id
             WHERE g.user_id = ? AND p.date_saisie >= DATE_SUB(CURDATE(), INTERVAL 60 DAY)
             ORDER BY p.date_saisie ASC, p.id ASC',
            [$uid]
        );
        $marks = $this->safeAll(
            'SELECT day, kind FROM journey_marks
             WHERE user_id = ? AND day >= DATE_SUB(CURDATE(), INTERVAL 60 DAY)
             ORDER BY day ASC',
            [$uid]
        );
        $moods = $this->safeAll(
            'SELECT day, mood FROM mood_checkins
             WHERE user_id = ? AND day >= DATE_SUB(CURDATE(), INTERVAL 60 DAY)
             ORDER BY day ASC',
            [$uid]
        );
        $reflections = $this->safeAll(
            'SELECT date_reflexion FROM reflections
             WHERE user_id = ? AND date_reflexion >= DATE_SUB(CURDATE(), INTERVAL 60 DAY)',
            [$uid]
        );

        // 1. Goal Completion Vector
        $totalGoals = count($goals);
        $activeGoals = 0;
        $doneGoals = 0;
        $pctSum = 0.0;
        $latestByGoal = [];
        foreach ($progress as $p) {
            $latestByGoal[(int) $p['goal_id']] = (float) $p['valeur'];
        }
        foreach ($goals as $g) {
            if ($g['statut'] === 'en_cours') {
                $activeGoals++;
            } elseif ($g['statut'] === 'atteint') {
                $doneGoals++;
            }
            $s = (float) $g['valeur_depart'];
            $t = (float) $g['valeur_cible'];
            $gid = (int) $g['id'];
            if (isset($latestByGoal[$gid]) && abs($t - $s) >= 0.0001) {
                $ratio = ($latestByGoal[$gid] - $s) / ($t - $s);
                $pctSum += max(0.0, min(100.0, $ratio * 100.0));
            } elseif ($g['statut'] === 'atteint') {
                $pctSum += 100.0;
            }
        }
        $avgGoalPct = $totalGoals > 0 ? round($pctSum / $totalGoals, 1) : 0.0;

        // 2. Daily activity timeline (last 14 days vs prior 14 days)
        $today = new DateTimeImmutable(date('Y-m-d'));
        $activityByDay = [];
        $hardByDay = [];
        $moodByDay = [];

        foreach ($progress as $p) {
            $d = (string) $p['date_saisie'];
            $activityByDay[$d] = ($activityByDay[$d] ?? 0) + 1;
            $moodByDay[$d][] = (float) $p['humeur'];
        }
        foreach ($marks as $m) {
            $d = (string) $m['day'];
            if ($m['kind'] === 'done') {
                $activityByDay[$d] = ($activityByDay[$d] ?? 0) + 1;
            } else {
                $hardByDay[$d] = ($hardByDay[$d] ?? 0) + 1;
            }
        }
        foreach ($moods as $m) {
            $d = (string) $m['day'];
            $moodByDay[$d][] = (float) $m['mood'];
        }

        $recent14Active = 0;
        $prev14Active = 0;
        $recent14Count = 0;
        $prev14Count = 0;
        $sparkline = [];
        for ($i = 13; $i >= 0; $i--) {
            $d = $today->modify("-{$i} days")->format('Y-m-d');
            $cnt = $activityByDay[$d] ?? 0;
            if ($cnt > 0) {
                $recent14Active++;
            }
            $recent14Count += $cnt;
            $dayMood = isset($moodByDay[$d]) ? round(array_sum($moodByDay[$d]) / count($moodByDay[$d]), 2) : null;
            $sparkline[] = [
                'day'      => $d,
                'label'    => date('j M', strtotime($d)),
                'activity' => $cnt,
                'hard'     => $hardByDay[$d] ?? 0,
                'mood'     => $dayMood,
            ];
        }
        for ($i = 27; $i >= 14; $i--) {
            $d = $today->modify("-{$i} days")->format('Y-m-d');
            $cnt = $activityByDay[$d] ?? 0;
            if ($cnt > 0) {
                $prev14Active++;
            }
            $prev14Count += $cnt;
        }

        // Dimension A: Consistency (0-100)
        $consistency = (int) round(min(100, ($recent14Active / 14) * 100));

        // Dimension B: Momentum (0-100, 50 = steady, >50 accelerating, <50 slowing)
        if ($prev14Count === 0 && $recent14Count === 0) {
            $momentum = 20;
        } elseif ($prev14Count === 0) {
            $momentum = (int) min(100, 60 + $recent14Count * 5);
        } else {
            $ratio = $recent14Count / $prev14Count;
            $momentum = (int) max(0, min(100, round(50 * $ratio)));
        }

        // Dimension C: Emotional Balance & Volatility
        $allMoodVals = [];
        foreach ($moodByDay as $vals) {
            $allMoodVals[] = array_sum($vals) / count($vals);
        }
        $moodMean = $allMoodVals ? array_sum($allMoodVals) / count($allMoodVals) : 3.0;
        $moodVar = 0.0;
        if (count($allMoodVals) > 1) {
            foreach ($allMoodVals as $mv) {
                $moodVar += ($mv - $moodMean) ** 2;
            }
            $moodVar /= count($allMoodVals);
        }
        $moodStd = sqrt($moodVar);
        $emotionalBalance = (int) max(0, min(100, round((($moodMean - 1.0) / 4.0) * 100)));

        // Dimension D: Resilience (bounce-back within 3 days of a hard day)
        $hardDays = array_keys($hardByDay);
        if (!$hardDays) {
            $resilience = $recent14Active >= 3 ? 78 : 50;
        } else {
            $recovered = 0;
            foreach ($hardDays as $hd) {
                $hDate = new DateTimeImmutable($hd);
                for ($k = 1; $k <= 3; $k++) {
                    $nd = $hDate->modify("+{$k} days")->format('Y-m-d');
                    if (($activityByDay[$nd] ?? 0) > 0) {
                        $recovered++;
                        break;
                    }
                }
            }
            $resilience = (int) round(($recovered / count($hardDays)) * 100);
        }

        // Dimension E: Engagement (goals + notes + reflections)
        $notesCount = count(array_filter($progress, static fn($p) => trim((string) ($p['note'] ?? '')) !== ''));
        $engagement = (int) max(0, min(100, round(
            min(40, $activeGoals * 12)
            + min(30, $doneGoals * 10)
            + min(15, $notesCount * 3)
            + min(15, count($reflections) * 5)
        )));

        $readiness = (int) round(
            $momentum * 0.22
            + $consistency * 0.22
            + $resilience * 0.22
            + $emotionalBalance * 0.18
            + $engagement * 0.16
        );

        $phase = match (true) {
            $readiness >= 78 => ['key' => 'thriving',   'label' => 'Thriving',   'desc' => 'Strong momentum, resilient bounce-back, and steady habits.'],
            $readiness >= 56 => ['key' => 'steady',     'label' => 'Steady',     'desc' => 'Consistent effort is building durable recovery rhythms.'],
            $readiness >= 34 => ['key' => 'building',   'label' => 'Building',   'desc' => 'Key foundations are taking root — keep steps small and kind.'],
            default          => ['key' => 'foundation', 'label' => 'Foundation', 'desc' => 'Early phase. One small action today shifts your trajectory.'],
        };

        return [
            'readiness'      => $readiness,
            'phase'          => $phase,
            'dimensions'     => [
                ['key' => 'momentum',    'label' => 'Momentum',          'score' => $momentum,         'hint' => "{$recent14Count} actions (14d) vs {$prev14Count} prior"],
                ['key' => 'consistency', 'label' => 'Consistency',       'score' => $consistency,      'hint' => "{$recent14Active}/14 active days"],
                ['key' => 'resilience',  'label' => 'Resilience',        'score' => $resilience,       'hint' => $hardDays ? 'Recovery after hard days' : 'Ready for tough days'],
                ['key' => 'emotional',   'label' => 'Emotional Balance', 'score' => $emotionalBalance, 'hint' => 'Avg mood ' . round($moodMean, 1) . '/5 (σ=' . round($moodStd, 2) . ')'],
                ['key' => 'engagement',  'label' => 'Engagement',        'score' => $engagement,       'hint' => "{$totalGoals} goals · {$notesCount} notes · " . count($reflections) . ' reflections'],
            ],
            'stats'          => [
                'total_goals'    => $totalGoals,
                'active_goals'   => $activeGoals,
                'done_goals'     => $doneGoals,
                'avg_goal_pct'   => $avgGoalPct,
                'recent_actions' => $recent14Count,
                'prev_actions'   => $prev14Count,
                'mood_mean'      => round($moodMean, 2),
                'mood_std'       => round($moodStd, 2),
                'hard_days_60d'  => count($hardDays),
            ],
            'sparkline'      => $sparkline,
        ];
    }
}
