<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

/** M3 entity 1/2: Goal. All user-facing reads are ownership-scoped. */
class GoalModel
{
    private PDO $db;
    public function __construct(?PDO $db = null) { $this->db = $db ?? Database::getConnexion(); }

    public function adminStats(): array
    {
        $status=$this->db->query('SELECT statut, COUNT(*) total FROM goals GROUP BY statut')->fetchAll();
        $cats=$this->db->query('SELECT categorie, COUNT(*) total FROM goals GROUP BY categorie')->fetchAll();
        $monthly=$this->db->query('SELECT DATE_FORMAT(created_at,"%Y-%m") mois, COUNT(*) total FROM goals WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH) GROUP BY mois ORDER BY mois')->fetchAll();
        $total=(int)$this->db->query('SELECT COUNT(*) FROM goals')->fetchColumn();
        $done=(int)$this->db->query('SELECT COUNT(*) FROM goals WHERE statut="atteint"')->fetchColumn();
        $mood=$this->db->query('SELECT AVG(d.moyenne) FROM (SELECT p.date_saisie, AVG(p.humeur) moyenne FROM progress p GROUP BY p.date_saisie) d')->fetchColumn();
        $late=(int)$this->db->query('SELECT COUNT(*) FROM goals WHERE statut="en_cours" AND date_cible<CURDATE()')->fetchColumn();
        return ['status'=>$status,'categories'=>$cats,'monthly'=>$monthly,'total'=>$total,'success_rate'=>$total ? round($done*100/$total,1):0,'average_mood'=>$mood===null?null:round((float)$mood,1),'late'=>$late];
    }
    public function aggregateExport(): array
    { return $this->db->query('SELECT categorie, statut, COUNT(*) AS total FROM goals GROUP BY categorie, statut ORDER BY categorie, statut')->fetchAll(); }

    /** Maps a My world focus/theme to a base goals.categorie ENUM value. */
    public static function mapCategory(string $focus, string $theme = ''): string
    {
        if (in_array($focus, ['alcool', 'drogues', 'tabac'], true)) {
            return $focus;
        }
        return 'autre';
    }

    /** Maps a journey_steps status to a base goals.statut ENUM value. */
    public static function mapStatus(string $status): string
    {
        return match ($status) {
            'done'    => 'atteint',
            'resting' => 'en_pause',
            'let_go'  => 'abandonne',
            default   => 'en_cours',
        };
    }

    /** Finds the matching base goal row for a journey_step (scoped to user_id). */
    public function findForStep(int $uid, array $step): ?array
    {
        $title = trim((string) ($step['title'] ?? ''));
        if ($title === '') {
            return null;
        }
        $st = $this->db->prepare('SELECT * FROM goals WHERE user_id = :u AND titre = :t ORDER BY id ASC LIMIT 1');
        $st->execute(['u' => $uid, 't' => mb_substr($title, 0, 120)]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Ensures a journey_step has a matching row in the base `goals` table. Returns goal_id. */
    public function ensureForStep(int $uid, array $step, string $focus = 'none'): int
    {
        $existing = $this->findForStep($uid, $step);
        if ($existing) {
            return (int) $existing['id'];
        }
        $rhythm = (string) ($step['rhythm'] ?? 'once');
        $times = max(1, (int) ($step['times'] ?? 1));
        $created = !empty($step['created_at']) ? substr((string) $step['created_at'], 0, 10) : date('Y-m-d');
        $until = !empty($step['until']) ? (string) $step['until'] : date('Y-m-d', strtotime($created . ' +' . ($rhythm === 'weekly' ? ($times * 7) : max(7, $times)) . ' days'));
        if ($until < $created) {
            $until = $created;
        }
        $unit = $rhythm === 'weekly' ? 'weeks' : ($rhythm === 'daily' ? 'days' : 'step');
        $cat = self::mapCategory($focus, (string) ($step['theme'] ?? ''));
        $statut = self::mapStatus((string) ($step['status'] ?? 'active'));

        $st = $this->db->prepare(
            'INSERT INTO goals (user_id, titre, description, type, categorie, valeur_depart, valeur_cible, unite, date_debut, date_cible, statut)
             VALUES (:u, :titre, :desc, :type, :cat, 0.00, :cible, :unite, :debut, :date_cible, :statut)'
        );
        $st->execute([
            'u'          => $uid,
            'titre'      => mb_substr(trim((string) ($step['title'] ?? 'Goal')), 0, 120),
            'desc'       => ($why = trim((string) ($step['why'] ?? ''))) !== '' ? $why : null,
            'type'       => 'maintenir',
            'cat'        => $cat,
            'cible'      => (float) $times,
            'unite'      => $unit,
            'debut'      => $created,
            'date_cible' => $until,
            'statut'     => $statut,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Updates the status of the base goal matching a journey_step. */
    public function syncStepStatus(int $uid, array $step, string $status): void
    {
        $g = $this->findForStep($uid, $step);
        if (!$g) {
            return;
        }
        $st = $this->db->prepare('UPDATE goals SET statut = :s WHERE id = :id AND user_id = :u');
        $st->execute(['s' => self::mapStatus($status), 'id' => (int) $g['id'], 'u' => $uid]);
    }

    /** Records (or updates for the same date) a progress entry in the base `progress` table. */
    public function upsertProgress(int $uid, int $goalId, float $valeur, int $humeur = 3, ?string $note = null, ?string $date = null): bool
    {
        $chk = $this->db->prepare('SELECT id FROM goals WHERE id = :id AND user_id = :u LIMIT 1');
        $chk->execute(['id' => $goalId, 'u' => $uid]);
        if (!$chk->fetchColumn()) {
            return false;
        }
        $d = $date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : date('Y-m-d');
        $v = max(0.0, round($valeur, 2));
        $h = max(1, min(5, $humeur));
        $cleanNote = $note !== null && trim($note) !== '' ? mb_substr(trim($note), 0, 500) : null;

        $st = $this->db->prepare(
            'INSERT INTO progress (goal_id, date_saisie, valeur, humeur, note)
             VALUES (:g, :d, :v, :h, :n)
             ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), humeur = VALUES(humeur), note = COALESCE(VALUES(note), note)'
        );
        $st->execute(['g' => $goalId, 'd' => $d, 'v' => $v, 'h' => $h, 'n' => $cleanNote]);
        return true;
    }

    /** Removes a progress entry for a given date on a user-owned goal. */
    public function deleteProgressForDate(int $uid, int $goalId, string $date): void
    {
        $st = $this->db->prepare(
            'DELETE p FROM progress p JOIN goals g ON g.id = p.goal_id
             WHERE p.goal_id = :g AND p.date_saisie = :d AND g.user_id = :u'
        );
        $st->execute(['g' => $goalId, 'd' => $date, 'u' => $uid]);
    }

    /** Records a custom progress entry submitted by the user and returns [ok, message, meta]. */
    public function logUserProgress(int $uid, int $goalId, mixed $rawValue, mixed $rawMood, string $note = '', string $date = ''): array
    {
        $st = $this->db->prepare('SELECT * FROM goals WHERE id = :id AND user_id = :u LIMIT 1');
        $st->execute(['id' => $goalId, 'u' => $uid]);
        $goal = $st->fetch(PDO::FETCH_ASSOC);
        if (!$goal) {
            return [false, 'Goal not found.', []];
        }
        if (!is_numeric($rawValue) || (float) $rawValue < 0 || (float) $rawValue > 9999) {
            return [false, 'Enter a valid progress value (0 or higher).', []];
        }
        $val = round((float) $rawValue, 2);
        $mood = is_numeric($rawMood) ? (int) $rawMood : 3;
        if ($mood < 1 || $mood > 5) {
            $mood = 3;
        }
        $day = ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) ? $date : date('Y-m-d');
        $this->upsertProgress($uid, $goalId, $val, $mood, $note, $day);

        // Sync status bidirectionally with the latest value (up to target => reached, back below => in progress)
        $start = (float) $goal['valeur_depart'];
        $target = (float) $goal['valeur_cible'];
        $reached = $target >= $start ? ($val >= $target) : ($val <= $target);
        $newlyReached = false;
        $reverted = false;
        if ($reached && $goal['statut'] === 'en_cours') {
            $up = $this->db->prepare("UPDATE goals SET statut = 'atteint' WHERE id = :id AND user_id = :u");
            $up->execute(['id' => $goalId, 'u' => $uid]);
            $newlyReached = true;
        } elseif (!$reached && $goal['statut'] === 'atteint') {
            $up = $this->db->prepare("UPDATE goals SET statut = 'en_cours' WHERE id = :id AND user_id = :u");
            $up->execute(['id' => $goalId, 'u' => $uid]);
            $reverted = true;
        }
        $msg = $newlyReached
            ? 'Progress saved. You reached your target — your island is blooming!'
            : ($reverted ? 'Progress saved. Your island adjusted to your current progress — keep going!' : 'Progress saved.');
        return [true, $msg, [
            'goal'          => $goal,
            'day'           => $day,
            'mood'          => $mood,
            'note'          => $note,
            'reached'       => $reached,
            'newly_reached' => $newlyReached,
            'reverted'      => $reverted,
        ]];
    }

    /** Backfills/syncs a user's journey_steps and journey_marks into the base `goals` and `progress` tables. */
    public function syncUserSteps(int $uid, string $focus = 'none'): void
    {
        try {
            $st = $this->db->prepare('SELECT * FROM journey_steps WHERE user_id = :u ORDER BY id ASC');
            $st->execute(['u' => $uid]);
            $steps = $st->fetchAll(PDO::FETCH_ASSOC);
            foreach ($steps as $step) {
                $goalId = $this->ensureForStep($uid, $step, $focus);
                $this->syncStepStatus($uid, $step, (string) $step['status']);

                $ms = $this->db->prepare('SELECT day, feeling, note FROM journey_marks WHERE user_id = :u AND step_id = :s ORDER BY day ASC, id ASC');
                $ms->execute(['u' => $uid, 's' => (int) $step['id']]);
                $marks = $ms->fetchAll(PDO::FETCH_ASSOC);
                $running = 0;
                foreach ($marks as $m) {
                    $running++;
                    $h = $m['feeling'] !== null ? (int) $m['feeling'] : ($step['feeling'] !== null ? (int) $step['feeling'] : 3);
                    $this->upsertProgress($uid, $goalId, (float) $running, $h, $m['note'] !== null ? (string) $m['note'] : null, (string) $m['day']);
                }
            }
        } catch (Throwable $e) {
            error_log('GoalModel::syncUserSteps: ' . $e->getMessage());
        }
    }

    /** Creates a new base goal directly from the user's form input. Returns [ok, message]. */
    public function createUserGoal(int $uid, array $in): array
    {
        $titre = trim((string) ($in['titre'] ?? ''));
        $desc = trim((string) ($in['description'] ?? ''));
        $type = (string) ($in['type'] ?? 'arreter');
        $cat = (string) ($in['categorie'] ?? 'tabac');
        $unite = trim((string) ($in['unite'] ?? ''));
        $startRaw = $in['valeur_depart'] ?? '';
        $targetRaw = $in['valeur_cible'] ?? '';
        $dateCible = trim((string) ($in['date_cible'] ?? ''));

        if ($titre === '' || mb_strlen($titre) > 120) {
            return [false, 'Write a goal title (120 characters at most).'];
        }
        if (!in_array($type, ['reduire', 'arreter', 'maintenir'], true)) {
            $type = 'arreter';
        }
        if (!in_array($cat, ['alcool', 'drogues', 'tabac', 'autre'], true)) {
            $cat = 'autre';
        }
        if ($unite === '' || mb_strlen($unite) > 30) {
            return [false, 'Enter a short unit (e.g. cigarettes/day, drinks/day, minutes).'];
        }
        if (!is_numeric($startRaw) || !is_numeric($targetRaw) || (float) $startRaw < 0 || (float) $targetRaw < 0) {
            return [false, 'Start and target values must be 0 or higher.'];
        }
        $start = round((float) $startRaw, 2);
        $target = round((float) $targetRaw, 2);
        if ($type === 'arreter') {
            $target = 0.0;
        }
        $today = date('Y-m-d');
        if ($dateCible === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateCible) || $dateCible < $today) {
            $dateCible = date('Y-m-d', strtotime('+30 days'));
        }

        $st = $this->db->prepare(
            'INSERT INTO goals (user_id, titre, description, type, categorie, valeur_depart, valeur_cible, unite, date_debut, date_cible, statut)
             VALUES (:u, :titre, :desc, :type, :cat, :start, :target, :unite, :debut, :date_cible, "en_cours")'
        );
        $st->execute([
            'u'          => $uid,
            'titre'      => $titre,
            'desc'       => $desc !== '' ? mb_substr($desc, 0, 500) : null,
            'type'       => $type,
            'cat'        => $cat,
            'start'      => $start,
            'target'     => $target,
            'unite'      => $unite,
            'debut'      => $today,
            'date_cible' => $dateCible,
        ]);
        return [true, 'Goal created. You can now log daily progress toward it.'];
    }

    /** Returns every goal created by this user together with their own progress entries and percentage. */
    public function listUserGoalsWithProgress(int $uid): array
    {
        $st = $this->db->prepare('SELECT * FROM goals WHERE user_id = :u ORDER BY (statut = "en_cours") DESC, (statut = "en_pause") DESC, created_at DESC, id DESC');
        $st->execute(['u' => $uid]);
        $goals = $st->fetchAll(PDO::FETCH_ASSOC);
        if (!$goals) {
            return [];
        }
        $ids = array_map(static fn($g) => (int) $g['id'], $goals);
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $ps = $this->db->prepare("SELECT * FROM progress WHERE goal_id IN ($ph) ORDER BY date_saisie DESC, id DESC");
        $ps->execute($ids);
        $byGoal = [];
        foreach ($ps->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $byGoal[(int) $row['goal_id']][] = $row;
        }
        foreach ($goals as &$g) {
            $entries = $byGoal[(int) $g['id']] ?? [];
            $g['entries'] = $entries;
            $g['entry_count'] = count($entries);
            $start = (float) $g['valeur_depart'];
            $target = (float) $g['valeur_cible'];
            $latest = $entries ? (float) $entries[0]['valeur'] : null;
            $g['latest_value'] = $latest;
            $g['latest_mood'] = $entries ? (int) $entries[0]['humeur'] : null;
            $g['is_reducing'] = $target < $start;
            if ($latest !== null && abs($target - $start) >= 0.0001) {
                $ratio = ($latest - $start) / ($target - $start);
                $pct = (int) max(0, min(100, round($ratio * 100)));
            } elseif ($g['statut'] === 'atteint') {
                $pct = 100;
            } else {
                $pct = 0;
            }
            $g['pct'] = $pct;
            $g['delta'] = $latest !== null ? round($latest - $start, 2) : null;
            $g['stage'] = match (true) {
                $pct >= 100 => 'Full sanctuary',
                $pct >= 75  => 'Blooming & colorful',
                $pct >= 50  => 'Cozy & alive',
                $pct >= 25  => 'First sprouts',
                $pct > 0    => 'Early seed',
                default     => 'Wild & bare',
            };
            // Deterministic unique biome per goal so multiple goals always look distinct
            $biomes = ['coast', 'meadow', 'forest', 'oasis', 'mountain'];
            $catBias = ['tabac' => 0, 'autre' => 1, 'drogues' => 2, 'alcool' => 3];
            $bIdx = (($catBias[(string) ($g['categorie'] ?? 'autre')] ?? 1) + ((int) $g['id'] % 2 === 0 ? 0 : 1)) % count($biomes);
            $g['biome'] = $biomes[$bIdx];
        }
        unset($g);
        return $goals;
    }

    /** Returns the user's recent daily progress entries across all their goals (entity 2: progress). */
    public function listUserProgressFeed(int $uid, int $limit = 30): array
    {
        $st = $this->db->prepare(
            'SELECT p.*, g.titre AS goal_titre, g.unite, g.type AS goal_type, g.valeur_depart, g.valeur_cible
             FROM progress p
             JOIN goals g ON g.id = p.goal_id
             WHERE g.user_id = :u
             ORDER BY p.date_saisie DESC, p.id DESC
             LIMIT ' . max(1, min(100, $limit))
        );
        $st->execute(['u' => $uid]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }
}
