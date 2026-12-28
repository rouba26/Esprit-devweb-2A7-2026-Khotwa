<?php
/**
 * M4 · Emotional & Social Support — new features:
 * daily mood check-ins (table mood_checkins) and supportive reactions on group messages (table post_reactions).
 */
require_once __DIR__ . '/../config/database.php';

class WellbeingModel
{
    /** Mood scale, from hardest to best day. */
    public const MOODS = [
        1 => 'Very hard',
        2 => 'Hard',
        3 => 'Okay',
        4 => 'Good',
        5 => 'Great',
    ];

    /** Kinds of reaction a member can leave on a message. */
    public const REACTIONS = [
        'relate'   => 'I relate',
        'strength' => 'Sending strength',
        'proud'    => 'Proud of you',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ---------- mood ----------

    /** Saves today's mood (a second check-in the same day replaces the first). */
    public function saveMood(int $userId, int $mood, string $note): void
    {
        $stmt = $this->db->prepare('INSERT INTO mood_checkins (user_id, mood, note, day) VALUES (:u, :m, :n, CURDATE())
            ON DUPLICATE KEY UPDATE mood = VALUES(mood), note = VALUES(note), created_at = CURRENT_TIMESTAMP');
        $stmt->execute(['u' => $userId, 'm' => $mood, 'n' => $note !== '' ? $note : null]);
    }

    public function todayMood(int $userId): ?array
    {
        $stmt = $this->db->prepare('SELECT mood, note FROM mood_checkins WHERE user_id = :u AND day = CURDATE()');
        $stmt->execute(['u' => $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** Mood of the last $days days, keyed by date (Y-m-d); days without a check-in are absent. */
    public function moodHistory(int $userId, int $days = 30): array
    {
        $stmt = $this->db->prepare('SELECT day, mood, note FROM mood_checkins
            WHERE user_id = :u AND day > DATE_SUB(CURDATE(), INTERVAL :d DAY) ORDER BY day');
        $stmt->bindValue('u', $userId, PDO::PARAM_INT);
        $stmt->bindValue('d', $days, PDO::PARAM_INT);
        $stmt->execute();
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[$r['day']] = ['mood' => (int) $r['mood'], 'note' => $r['note']];
        }
        return $out;
    }

    public function deleteMoodHistory(int $userId): void
    {
        $this->db->prepare('DELETE FROM mood_checkins WHERE user_id = :u')->execute(['u' => $userId]);
    }

    // ---------- reactions ----------

    /** Whether a member may react to this message: a visible public message in an active group. */
    public function canReact(int $postId): ?int
    {
        $stmt = $this->db->prepare("SELECT p.group_id FROM posts p JOIN support_groups g ON g.id = p.group_id
            WHERE p.id = :id AND p.type = 'public' AND p.statut <> 'masque' AND g.statut = 'actif'");
        $stmt->execute(['id' => $postId]);
        $g = $stmt->fetchColumn();
        return $g === false ? null : (int) $g;
    }

    /** Adds the reaction, or removes it when the member had already left it. Returns true when added. */
    public function toggleReaction(int $postId, int $userId, string $kind): bool
    {
        $del = $this->db->prepare('DELETE FROM post_reactions WHERE post_id = :p AND user_id = :u AND kind = :k');
        $del->execute(['p' => $postId, 'u' => $userId, 'k' => $kind]);
        if ($del->rowCount() > 0) {
            return false;
        }
        $this->db->prepare('INSERT INTO post_reactions (post_id, user_id, kind) VALUES (:p, :u, :k)')
            ->execute(['p' => $postId, 'u' => $userId, 'k' => $kind]);
        return true;
    }

    /** For each message id: counts per kind and the kinds the viewer left. */
    public function reactionsFor(array $postIds, int $viewerId): array
    {
        $postIds = array_values(array_unique(array_map('intval', $postIds)));
        if (!$postIds) { return []; }
        $in = implode(',', array_fill(0, count($postIds), '?'));
        $stmt = $this->db->prepare("SELECT post_id, kind, COUNT(*) AS n, MAX(user_id = ?) AS mine
            FROM post_reactions WHERE post_id IN ($in) GROUP BY post_id, kind");
        $stmt->execute(array_merge([$viewerId], $postIds));
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int) $r['post_id']]['counts'][$r['kind']] = (int) $r['n'];
            if ((int) $r['mine'] === 1) { $out[(int) $r['post_id']]['mine'][$r['kind']] = true; }
        }
        return $out;
    }

    // ---------- back office (aggregated only: no individual mood is ever shown) ----------

    public function adminStats(): array
    {
        $db = $this->db;
        $moodDist = array_fill_keys(array_keys(self::MOODS), 0);
        foreach ($db->query('SELECT mood, COUNT(*) n FROM mood_checkins WHERE day > DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY mood') as $r) {
            $moodDist[(int) $r['mood']] = (int) $r['n'];
        }
        $daily = $db->query('SELECT day, ROUND(AVG(mood), 2) avg_mood, COUNT(*) n FROM mood_checkins
            WHERE day > DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY day ORDER BY day')->fetchAll(PDO::FETCH_ASSOC);
        $reactions = array_fill_keys(array_keys(self::REACTIONS), 0);
        foreach ($db->query('SELECT kind, COUNT(*) n FROM post_reactions GROUP BY kind') as $r) {
            $reactions[$r['kind']] = (int) $r['n'];
        }
        $topPosts = $db->query("SELECT p.id, p.contenu, p.anonyme, u.username, g.nom AS group_name, g.id AS group_id, COUNT(r.post_id) n
            FROM post_reactions r JOIN posts p ON p.id = r.post_id JOIN users u ON u.id = p.user_id JOIN support_groups g ON g.id = p.group_id
            GROUP BY p.id ORDER BY n DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
        return [
            'moodDist'     => $moodDist,
            'moodDaily'    => $daily,
            'moodMembers'  => (int) $db->query('SELECT COUNT(DISTINCT user_id) FROM mood_checkins WHERE day > DATE_SUB(CURDATE(), INTERVAL 30 DAY)')->fetchColumn(),
            'moodToday'    => (int) $db->query('SELECT COUNT(*) FROM mood_checkins WHERE day = CURDATE()')->fetchColumn(),
            'lowToday'     => (int) $db->query('SELECT COUNT(*) FROM mood_checkins WHERE day = CURDATE() AND mood <= 2')->fetchColumn(),
            'reactions'    => $reactions,
            'topPosts'     => $topPosts,
            'anonShare'    => (int) $db->query("SELECT COALESCE(ROUND(100 * AVG(anonyme)), 0) FROM posts WHERE type = 'public'")->fetchColumn(),
        ];
    }
}
