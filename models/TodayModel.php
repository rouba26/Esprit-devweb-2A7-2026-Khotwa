<?php
/** What is waiting for a member today, read only. */
class TodayModel
{
    public static function forUser(PDO $db, int $uid): array
    {
        $one = static function (string $sql) use ($db, $uid) {
            $st = $db->prepare($sql);
            $st->execute(['u' => $uid]);
            return $st->fetch(PDO::FETCH_ASSOC) ?: null;
        };
        $all = static function (string $sql) use ($db, $uid): array {
            $st = $db->prepare($sql);
            $st->execute(['u' => $uid]);
            return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        };
        return [
            'goals'  => (int) ($one("SELECT COUNT(*) n FROM journey_steps WHERE user_id = :u AND status = 'active'")['n'] ?? 0),
            // repeated goals not marked yet today (or this week)
            'todo'   => (int) ($one("SELECT COUNT(*) n FROM journey_steps s WHERE s.user_id = :u AND s.status = 'active' AND s.rhythm <> 'once'
                         AND (SELECT COUNT(*) FROM journey_marks m WHERE m.step_id = s.id) < s.times
                         AND NOT EXISTS (SELECT 1 FROM journey_marks m WHERE m.step_id = s.id
                             AND m.slot = CONCAT('s', s.id, ':', IF(s.rhythm = 'weekly', DATE_FORMAT(CURDATE(), '%x-W%v'), CURDATE())))")['n'] ?? 0),
            'mood'   => (bool) $one('SELECT id FROM mood_checkins WHERE user_id = :u AND day = CURDATE() LIMIT 1'),
            // the moods of the last 30 days, oldest first, for the jar on the shelf
            'lights' => $all('SELECT mood FROM mood_checkins WHERE user_id = :u AND day > DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND day <= CURDATE() ORDER BY day'),
            'event'  => $one("SELECT e.id, e.titre, e.date_event, e.heure FROM events e JOIN event_registrations r ON r.event_id = e.id
                         WHERE r.user_id = :u AND e.statut = 'publie' AND TIMESTAMP(e.date_event, e.heure) >= NOW() ORDER BY e.date_event, e.heure LIMIT 1"),
            'letter' => $one("SELECT date_cible FROM posts WHERE user_id = :u AND type = 'capsule' AND date_cible >= CURDATE() ORDER BY date_cible LIMIT 1"),
            'book'   => $one("SELECT l.id, l.titre FROM lessons l JOIN lesson_bookmarks b ON b.lesson_id = l.id
                         LEFT JOIN lesson_progress p ON p.lesson_id = l.id AND p.user_id = b.user_id
                         WHERE b.user_id = :u AND p.lesson_id IS NULL AND l.statut = 'publie' ORDER BY l.id DESC LIMIT 1"),
        ];
    }
}
