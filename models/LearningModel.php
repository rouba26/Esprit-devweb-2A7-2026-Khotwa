<?php
/**
 * M5 · Prevention & Education — new features: finished lessons, saved lessons, quiz attempts,
 * badges and learning streak, and the "Myth or fact of the day" (tables lesson_progress, lesson_bookmarks,
 * quiz_attempts, myth_facts, myth_answers).
 */
require_once __DIR__ . '/../config/database.php';

class LearningModel
{
    /** Badges: key => [title, how to earn it]. Earned state is computed from the member's activity. */
    public const BADGES = [
        'first_lesson' => ['First step', 'Finish your first lesson'],
        'three_lessons' => ['Curious mind', 'Finish 3 lessons'],
        'five_lessons' => ['Well informed', 'Finish 5 lessons'],
        'first_pass'   => ['Quiz starter', 'Pass your first quiz'],
        'five_passes'  => ['Quiz champion', 'Pass 5 quizzes'],
        'perfect'      => ['Perfect score', 'Answer every question of a quiz right'],
        'myth_buster'  => ['Myth buster', 'Get 5 myth-or-fact answers right'],
        'streak_7'     => ['One full week', 'Learn something 7 days in a row'],
        'collector'    => ['Collector', 'Save 3 lessons for later'],
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private function one(string $sql, array $p): int
    {
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return (int) $st->fetchColumn();
    }

    /** Reading time in minutes (about 200 words a minute, at least 1). */
    public static function readingMinutes(string $text): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags($text)) / 200));
    }

    // ---------- finished / saved lessons ----------

    public function finishedIds(int $uid): array
    {
        $st = $this->db->prepare('SELECT lesson_id FROM lesson_progress WHERE user_id = :u');
        $st->execute(['u' => $uid]);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    public function savedIds(int $uid): array
    {
        $st = $this->db->prepare('SELECT lesson_id FROM lesson_bookmarks WHERE user_id = :u');
        $st->execute(['u' => $uid]);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Adds the row, or removes it if it was there. Returns true when added. */
    private function toggle(string $table, int $uid, int $lessonId): bool
    {
        $del = $this->db->prepare("DELETE FROM $table WHERE user_id = :u AND lesson_id = :l");
        $del->execute(['u' => $uid, 'l' => $lessonId]);
        if ($del->rowCount() > 0) { return false; }
        $this->db->prepare("INSERT INTO $table (user_id, lesson_id) VALUES (:u, :l)")->execute(['u' => $uid, 'l' => $lessonId]);
        return true;
    }

    public function toggleFinished(int $uid, int $lessonId): bool { return $this->toggle('lesson_progress', $uid, $lessonId); }
    public function toggleSaved(int $uid, int $lessonId): bool { return $this->toggle('lesson_bookmarks', $uid, $lessonId); }

    public function markFinished(int $uid, int $lessonId): void
    {
        $this->db->prepare('INSERT IGNORE INTO lesson_progress (user_id, lesson_id) VALUES (:u, :l)')->execute(['u' => $uid, 'l' => $lessonId]);
    }

    public function isPublished(int $lessonId): bool
    {
        return $this->one("SELECT COUNT(*) FROM lessons WHERE id = :id AND statut = 'publie'", ['id' => $lessonId]) > 0;
    }

    private function lessonList(string $table, string $dateCol, int $uid): array
    {
        $st = $this->db->prepare("SELECT l.id, l.titre, l.resume, l.categorie, l.niveau, l.contenu, t.$dateCol AS at
            FROM $table t JOIN lessons l ON l.id = t.lesson_id WHERE t.user_id = :u AND l.statut = 'publie' ORDER BY t.$dateCol DESC");
        $st->execute(['u' => $uid]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function savedLessons(int $uid): array { return $this->lessonList('lesson_bookmarks', 'created_at', $uid); }
    public function finishedLessons(int $uid): array { return $this->lessonList('lesson_progress', 'finished_at', $uid); }

    // ---------- quiz attempts ----------

    public function recordAttempt(int $uid, int $quizId, int $score, int $max, bool $passed): void
    {
        $this->db->prepare('INSERT INTO quiz_attempts (user_id, quiz_id, score, score_max, passed) VALUES (:u, :q, :s, :m, :p)')
            ->execute(['u' => $uid, 'q' => $quizId, 's' => $score, 'm' => $max, 'p' => $passed ? 1 : 0]);
    }

    public function attempts(int $uid, int $limit = 20): array
    {
        $st = $this->db->prepare('SELECT a.*, q.titre AS quiz_title, q.lesson_id FROM quiz_attempts a JOIN quizzes q ON q.id = a.quiz_id
            WHERE a.user_id = :u ORDER BY a.created_at DESC, a.id DESC LIMIT :lim');
        $st->bindValue('u', $uid, PDO::PARAM_INT);
        $st->bindValue('lim', $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Best score per quiz for this member: quiz_id => [score, max, passed]. */
    public function bestScores(int $uid): array
    {
        $st = $this->db->prepare('SELECT quiz_id, MAX(score) AS score, MAX(score_max) AS score_max, MAX(passed) AS passed FROM quiz_attempts WHERE user_id = :u GROUP BY quiz_id');
        $st->execute(['u' => $uid]);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) { $out[(int) $r['quiz_id']] = $r; }
        return $out;
    }

    // ---------- summary, streak, badges ----------

    /** Days in a row (ending today or yesterday) with any learning activity. */
    public function streak(int $uid): int
    {
        $st = $this->db->prepare('SELECT d FROM (
              SELECT DATE(finished_at) d FROM lesson_progress WHERE user_id = :u1
              UNION SELECT DATE(created_at) FROM quiz_attempts WHERE user_id = :u2
              UNION SELECT answered_on FROM myth_answers WHERE user_id = :u3) x ORDER BY d DESC LIMIT 400');
        $st->execute(['u1' => $uid, 'u2' => $uid, 'u3' => $uid]);
        $days = $st->fetchAll(PDO::FETCH_COLUMN);
        $expected = new DateTime('today');
        if ($days && $days[0] !== $expected->format('Y-m-d')) { $expected->modify('-1 day'); }
        $n = 0;
        foreach ($days as $d) {
            if ($d !== $expected->format('Y-m-d')) { break; }
            $n++;
            $expected->modify('-1 day');
        }
        return $n;
    }

    public function summary(int $uid): array
    {
        $p = ['u' => $uid];
        return [
            'finished'     => $this->one("SELECT COUNT(*) FROM lesson_progress lp JOIN lessons l ON l.id = lp.lesson_id WHERE lp.user_id = :u AND l.statut = 'publie'", $p),
            'published'    => $this->one("SELECT COUNT(*) FROM lessons WHERE statut = 'publie'", []),
            'saved'        => $this->one('SELECT COUNT(*) FROM lesson_bookmarks WHERE user_id = :u', $p),
            'attempts'     => $this->one('SELECT COUNT(*) FROM quiz_attempts WHERE user_id = :u', $p),
            'passed'       => $this->one('SELECT COUNT(DISTINCT quiz_id) FROM quiz_attempts WHERE user_id = :u AND passed = 1', $p),
            'perfect'      => $this->one('SELECT COUNT(*) FROM quiz_attempts WHERE user_id = :u AND score = score_max AND score_max > 0', $p),
            'mythAnswered' => $this->one('SELECT COUNT(*) FROM myth_answers WHERE user_id = :u', $p),
            'mythCorrect'  => $this->one('SELECT COUNT(*) FROM myth_answers WHERE user_id = :u AND correct = 1', $p),
            'streak'       => $this->streak($uid),
        ];
    }

    /** key => [title, how, earned(bool), progress text]. */
    public static function badges(array $s): array
    {
        $rules = [
            'first_lesson'  => [$s['finished'], 1],
            'three_lessons' => [$s['finished'], 3],
            'five_lessons'  => [$s['finished'], 5],
            'first_pass'    => [$s['passed'], 1],
            'five_passes'   => [$s['passed'], 5],
            'perfect'       => [$s['perfect'], 1],
            'myth_buster'   => [$s['mythCorrect'], 5],
            'streak_7'      => [$s['streak'], 7],
            'collector'     => [$s['saved'], 3],
        ];
        $out = [];
        foreach (self::BADGES as $key => [$title, $how]) {
            [$have, $need] = $rules[$key];
            $out[$key] = ['title' => $title, 'how' => $how, 'earned' => $have >= $need, 'have' => min($have, $need), 'need' => $need];
        }
        return $out;
    }

    // ---------- myth or fact of the day ----------

    /** Today's statement for this member, with their answer if they already answered today. */
    public function mythOfDay(int $uid): ?array
    {
        $st = $this->db->prepare('SELECT m.*, a.answer, a.correct FROM myth_answers a JOIN myth_facts m ON m.id = a.myth_id WHERE a.user_id = :u AND a.answered_on = CURDATE()');
        $st->execute(['u' => $uid]);
        $done = $st->fetch(PDO::FETCH_ASSOC);
        if ($done) { return $done; }
        $ids = $this->db->query('SELECT id FROM myth_facts WHERE actif = 1 ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
        if (!$ids) { return null; }
        $id = (int) $ids[(int) floor(time() / 86400) % count($ids)];
        $st = $this->db->prepare('SELECT * FROM myth_facts WHERE id = :id');
        $st->execute(['id' => $id]);
        $m = $st->fetch(PDO::FETCH_ASSOC);
        return $m ? $m + ['answer' => null, 'correct' => null] : null;
    }

    /** Records today's answer. Returns the statement with the result, or null if not allowed. */
    public function answerMyth(int $uid, int $mythId, bool $saysFact): ?array
    {
        $today = $this->mythOfDay($uid);
        if (!$today || (int) $today['id'] !== $mythId || $today['answer'] !== null) { return null; }
        $correct = $saysFact === (bool) $today['is_fact'];
        $this->db->prepare('INSERT IGNORE INTO myth_answers (user_id, answered_on, myth_id, answer, correct) VALUES (:u, CURDATE(), :m, :a, :c)')
            ->execute(['u' => $uid, 'm' => $mythId, 'a' => $saysFact ? 1 : 0, 'c' => $correct ? 1 : 0]);
        return $this->mythOfDay($uid);
    }

    // ---------- back office ----------

    public function allMyths(): array
    {
        return $this->db->query('SELECT m.*, COUNT(a.myth_id) AS answers, COALESCE(ROUND(100 * AVG(a.correct)), 0) AS success
            FROM myth_facts m LEFT JOIN myth_answers a ON a.myth_id = m.id GROUP BY m.id ORDER BY m.actif DESC, m.id DESC')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findMyth(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM myth_facts WHERE id = :id');
        $st->execute(['id' => $id]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function saveMyth(?int $id, array $d): void
    {
        $p = ['s' => $d['statement'], 'f' => $d['is_fact'], 'e' => $d['explanation'], 'c' => $d['categorie'], 'a' => $d['actif']];
        if ($id) {
            $p['id'] = $id;
            $this->db->prepare('UPDATE myth_facts SET statement = :s, is_fact = :f, explanation = :e, categorie = :c, actif = :a WHERE id = :id')->execute($p);
        } else {
            $this->db->prepare('INSERT INTO myth_facts (statement, is_fact, explanation, categorie, actif) VALUES (:s, :f, :e, :c, :a)')->execute($p);
        }
    }

    public function statementExists(string $statement, ?int $exceptId): bool
    {
        return $this->one('SELECT COUNT(*) FROM myth_facts WHERE statement = :s AND id <> :id', ['s' => $statement, 'id' => (int) $exceptId]) > 0;
    }

    public function toggleMyth(int $id): void
    {
        $this->db->prepare('UPDATE myth_facts SET actif = 1 - actif WHERE id = :id')->execute(['id' => $id]);
    }

    public function deleteMyth(int $id): void
    {
        $this->db->prepare('DELETE FROM myth_facts WHERE id = :id')->execute(['id' => $id]);
    }

    public function adminStats(): array
    {
        $db = $this->db;
        $n = fn(string $sql) => (int) $db->query($sql)->fetchColumn();
        return [
            'learners'     => $n('SELECT COUNT(DISTINCT user_id) FROM (SELECT user_id FROM lesson_progress UNION SELECT user_id FROM quiz_attempts UNION SELECT user_id FROM myth_answers) x'),
            'finished'     => $n('SELECT COUNT(*) FROM lesson_progress'),
            'saved'        => $n('SELECT COUNT(*) FROM lesson_bookmarks'),
            'attempts'     => $n('SELECT COUNT(*) FROM quiz_attempts'),
            'passRate'     => $n('SELECT COALESCE(ROUND(100 * AVG(passed)), 0) FROM quiz_attempts'),
            'mythAnswers'  => $n('SELECT COUNT(*) FROM myth_answers'),
            'mythSuccess'  => $n('SELECT COALESCE(ROUND(100 * AVG(correct)), 0) FROM myth_answers'),
            'lessons'      => $db->query("SELECT l.id, l.titre, l.vues,
                                (SELECT COUNT(*) FROM lesson_progress p WHERE p.lesson_id = l.id) AS finished,
                                (SELECT COUNT(*) FROM lesson_bookmarks b WHERE b.lesson_id = l.id) AS saved
                              FROM lessons l WHERE l.statut = 'publie' ORDER BY finished DESC, l.vues DESC")->fetchAll(PDO::FETCH_ASSOC),
            'quizzes'      => $db->query('SELECT q.id, q.titre, COUNT(a.id) AS attempts, COALESCE(ROUND(100 * AVG(a.passed)), 0) AS pass_rate,
                                COALESCE(ROUND(AVG(a.score / NULLIF(a.score_max, 0)) * 100), 0) AS avg_score
                              FROM quizzes q LEFT JOIN quiz_attempts a ON a.quiz_id = q.id GROUP BY q.id ORDER BY attempts DESC')->fetchAll(PDO::FETCH_ASSOC),
            'hardestMyths' => $db->query('SELECT m.statement, m.is_fact, COUNT(a.myth_id) AS answers, ROUND(100 * AVG(a.correct)) AS success
                              FROM myth_facts m JOIN myth_answers a ON a.myth_id = m.id GROUP BY m.id ORDER BY success ASC, answers DESC LIMIT 5')->fetchAll(PDO::FETCH_ASSOC),
        ];
    }
}
